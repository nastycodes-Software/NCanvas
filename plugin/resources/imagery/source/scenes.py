"""
The website generator's own picture library, modelled and lit in code.

Every picture is a still life rendered with Cycles, so the generator never has to show clip art or
license stock photography. Colours stay near neutral on purpose: a look tints them with the brand
colour through a blend layer.

    blender -b -P scenes.py -- <out-dir> [--only=a,b] [--mode=day|night|both] [--size=1600x1200] [--samples=96]
"""
import math
import os
import random
import sys

import bpy
import bmesh
from mathutils import Matrix, Vector

ARGS = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
OUT = os.path.abspath(ARGS[0]) if ARGS else os.getcwd()
OPT = {a[2:].split('=')[0]: a.split('=')[1] for a in ARGS if a.startswith('--') and '=' in a}
W, H = (int(v) for v in OPT.get('size', '1600x1200').split('x'))
SAMPLES = int(OPT.get('samples', '96'))
MODE = OPT.get('mode', 'both')
night = False
rnd = random.Random(7)


# ── Materials ──────────────────────────────────────────────────────

def hexc(h):
    h = h.lstrip('#')
    c = [int(h[i:i + 2], 16) / 255 for i in (0, 2, 4)]
    return tuple(x / 12.92 if x <= 0.04045 else ((x + 0.055) / 1.055) ** 2.4 for x in c) + (1,)


def mat(color, rough=0.5, metal=0.0, trans=0.0, ior=1.45, emit=0.0, bump=0.0, scale=40.0, sheen=0.0, coat=0.0, stretch=None, second=None, detail=6.0):
    m = bpy.data.materials.new('m')
    m.use_nodes = True
    nt = m.node_tree
    b = nt.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = hexc(color)
    b.inputs['Roughness'].default_value = rough
    b.inputs['Metallic'].default_value = metal
    b.inputs['IOR'].default_value = ior
    b.inputs['Transmission Weight'].default_value = trans
    b.inputs['Coat Weight'].default_value = coat
    b.inputs['Sheen Weight'].default_value = sheen
    if emit:
        b.inputs['Emission Color'].default_value = hexc(color)
        b.inputs['Emission Strength'].default_value = emit
    if bump or second:
        tc = nt.nodes.new('ShaderNodeTexCoord')
        mp = nt.nodes.new('ShaderNodeMapping')
        if stretch:
            mp.inputs['Scale'].default_value = stretch
        n = nt.nodes.new('ShaderNodeTexNoise')
        n.inputs['Scale'].default_value = scale
        n.inputs['Detail'].default_value = detail
        nt.links.new(tc.outputs['Object'], mp.inputs['Vector'])
        nt.links.new(mp.outputs['Vector'], n.inputs['Vector'])
        if bump:
            bp = nt.nodes.new('ShaderNodeBump')
            bp.inputs['Strength'].default_value = bump
            bp.inputs['Distance'].default_value = 0.02
            nt.links.new(n.outputs['Fac'], bp.inputs['Height'])
            nt.links.new(bp.outputs['Normal'], b.inputs['Normal'])
        if second:
            r = nt.nodes.new('ShaderNodeValToRGB')
            r.color_ramp.elements[0].position = 0.32
            r.color_ramp.elements[1].position = 0.68
            r.color_ramp.elements[0].color = hexc(second)
            r.color_ramp.elements[1].color = hexc(color)
            nt.links.new(n.outputs['Fac'], r.inputs['Fac'])
            nt.links.new(r.outputs['Color'], b.inputs['Base Color'])
    return m


def pick(day, dark):
    return dark if night else day


def plaster(c=None):
    return mat(c or pick('#ebe7e0', '#2a2a2d'), 0.85, bump=0.12, scale=60)


def paper(c=None):
    return mat(c or pick('#f6f3ed', '#3a3a3e'), 0.7)


def ceramic(c=None):
    return mat(c or pick('#f3efe8', '#d9d4cb'), 0.28, coat=0.4)


def wood(c='#b98a5e', d='#8f6440'):
    return mat(c, 0.45, bump=0.15, scale=3.2, stretch=(1.2, 14, 14), second=d, detail=9)


def steel(c='#c9cbce', r=0.25):
    return mat(c, r, metal=1.0)


def dark_steel():
    return mat('#3c3e42', 0.35, metal=1.0)


def glass(c='#ffffff', r=0.0):
    return mat(c, r, trans=1.0, ior=1.45)


def linen(c=None):
    return mat(c or pick('#e6dfd3', '#4a4742'), 0.95, bump=0.3, scale=180, sheen=0.3)


def leafm():
    return mat('#5f7a4d', 0.45, second='#3f5a36', scale=4, coat=0.15)


# ── Meshes ─────────────────────────────────────────────────────────

def add(mesh, name='o', m=None, loc=(0, 0, 0), rot=(0, 0, 0), smooth=True):
    o = bpy.data.objects.new(name, mesh)
    bpy.context.collection.objects.link(o)
    o.location = loc
    o.rotation_euler = rot
    if m:
        o.data.materials.append(m)
    if smooth:
        for p in mesh.polygons:
            p.use_smooth = True
    return o


def box(size, loc=(0, 0, 0), m=None, rot=(0, 0, 0), bevel=0.02, seg=3):
    me = bpy.data.meshes.new('box')
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1)
    bmesh.ops.scale(bm, vec=size, verts=bm.verts)
    bm.to_mesh(me)
    bm.free()
    o = add(me, 'box', m, loc, rot, smooth=False)
    if bevel:
        mod = o.modifiers.new('b', 'BEVEL')
        mod.width = min(bevel, min(size) * 0.49)
        mod.segments = seg
        mod.harden_normals = True
        for p in me.polygons:
            p.use_smooth = True
    return o


def cyl(r, h, loc=(0, 0, 0), m=None, rot=(0, 0, 0), bevel=0.01, r2=None, seg=96):
    me = bpy.data.meshes.new('cyl')
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=seg, radius1=r, radius2=r if r2 is None else r2, depth=h)
    bm.to_mesh(me)
    bm.free()
    o = add(me, 'cyl', m, loc, rot)
    if bevel:
        mod = o.modifiers.new('b', 'BEVEL')
        mod.width = min(bevel, h * 0.45, r * 0.45)
        mod.segments = 3
        mod.limit_method = 'ANGLE'
        mod.harden_normals = True
    return o


def ball(r, loc=(0, 0, 0), m=None, scale=(1, 1, 1), rot=(0, 0, 0), noise=0.0, seed=0):
    me = bpy.data.meshes.new('ball')
    bm = bmesh.new()
    bmesh.ops.create_icosphere(bm, subdivisions=6, radius=r)
    if noise:
        from mathutils import noise as nz
        off = Vector((seed * 3.1, seed * 1.7, seed))
        for v in bm.verts:
            v.co += v.co.normalized() * nz.noise(v.co * (1.1 / r) + off) * noise * r
    bmesh.ops.scale(bm, vec=scale, verts=bm.verts)
    bm.to_mesh(me)
    bm.free()
    return add(me, 'ball', m, loc, rot)


def lathe(profile, loc=(0, 0, 0), m=None, rot=(0, 0, 0), steps=128, sub=2):
    """Rotates a list of (radius, height) around z."""
    verts, faces = [], []
    n = len(profile)
    for i in range(steps):
        a = 2 * math.pi * i / steps
        for r, z in profile:
            verts.append((r * math.cos(a), r * math.sin(a), z))
    for i in range(steps):
        j = (i + 1) % steps
        for k in range(n - 1):
            faces.append((i * n + k, j * n + k, j * n + k + 1, i * n + k + 1))
    me = bpy.data.meshes.new('lathe')
    me.from_pydata(verts, [], faces)
    bm = bmesh.new()
    bm.from_mesh(me)
    bmesh.ops.remove_doubles(bm, verts=bm.verts, dist=1e-5)
    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    bm.to_mesh(me)
    bm.free()
    o = add(me, 'lathe', m, loc, rot)
    if sub:
        s = o.modifiers.new('s', 'SUBSURF')
        s.levels = s.render_levels = sub
    return o


def tube(points, r, m=None, closed=False, smooth=True, res=24):
    cu = bpy.data.curves.new('tube', 'CURVE')
    cu.dimensions = '3D'
    cu.bevel_depth = r
    cu.bevel_resolution = 8
    cu.resolution_u = res
    cu.use_fill_caps = True
    if smooth:
        sp = cu.splines.new('NURBS')
        sp.points.add(len(points) - 1)
        for p, c in zip(sp.points, points):
            p.co = (*c, 1)
        sp.order_u = 4
        sp.use_endpoint_u = True
    else:
        sp = cu.splines.new('POLY')
        sp.points.add(len(points) - 1)
        for p, c in zip(sp.points, points):
            p.co = (*c, 1)
    sp.use_cyclic_u = closed
    o = bpy.data.objects.new('tube', cu)
    bpy.context.collection.objects.link(o)
    if m:
        cu.materials.append(m)
    return o


def pipe(points, r, m, bend=0.3):
    """A pipe with round bends through corner points."""
    pts = [Vector(p) for p in points]
    path = [pts[0]]
    for a, b, c in zip(pts, pts[1:], pts[2:]):
        u, v = (a - b).normalized(), (c - b).normalized()
        for t in [i / 12 for i in range(13)]:
            p, q = b + u * bend, b + v * bend
            path.append(p.lerp(b, t).lerp(b.lerp(q, t), t))
    path.append(pts[-1])
    return tube([tuple(p) for p in path], r, m, smooth=False)


def sheet(fn, nx=300, ny=300, sx=6.0, sy=6.0, m=None, loc=(0, 0, 0), rot=(0, 0, 0), thick=0.0):
    verts, faces = [], []
    for j in range(ny + 1):
        for i in range(nx + 1):
            x, y = (i / nx - 0.5) * sx, (j / ny - 0.5) * sy
            verts.append((x, y, fn(x, y)))
    for j in range(ny):
        for i in range(nx):
            a = j * (nx + 1) + i
            faces.append((a, a + 1, a + nx + 2, a + nx + 1))
    me = bpy.data.meshes.new('sheet')
    me.from_pydata(verts, [], faces)
    o = add(me, 'sheet', m, loc, rot)
    if thick:
        s = o.modifiers.new('t', 'SOLIDIFY')
        s.thickness = thick
    return o


def leaf(length, width, m, loc, rot, curl=0.5):
    def make():
        verts, faces = [], []
        n, k = 24, 8
        for i in range(n + 1):
            t = i / n
            w = width * math.sin(math.pi * t ** 0.75) ** 0.9
            for j in range(k + 1):
                s = j / k * 2 - 1
                verts.append((s * w / 2, t * length, -curl * t * t * length * 0.5 + abs(s) * w * 0.18))
        for i in range(n):
            for j in range(k):
                a = i * (k + 1) + j
                faces.append((a, a + 1, a + k + 2, a + k + 1))
        me = bpy.data.meshes.new('leaf')
        me.from_pydata(verts, [], faces)
        return me
    o = add(make(), 'leaf', m, loc, rot)
    s = o.modifiers.new('t', 'SOLIDIFY')
    s.thickness = 0.008
    return o


# ── Stage ──────────────────────────────────────────────────────────

def reset():
    bpy.ops.wm.read_factory_settings(use_empty=True)
    sc = bpy.context.scene
    sc.render.engine = 'CYCLES'
    prefs = bpy.context.preferences.addons['cycles'].preferences
    for kind in ('OPTIX', 'CUDA'):
        try:
            prefs.compute_device_type = kind
            prefs.get_devices()
            for d in prefs.devices:
                d.use = d.type != 'CPU'
            if any(d.use for d in prefs.devices):
                sc.cycles.device = 'GPU'
                break
        except Exception:
            continue
    sc.cycles.samples = SAMPLES
    sc.cycles.use_denoising = True
    sc.cycles.max_bounces = 8
    sc.cycles.caustics_refractive = False
    sc.cycles.caustics_reflective = False
    sc.render.resolution_x, sc.render.resolution_y = W, H
    sc.render.image_settings.file_format = 'WEBP'
    sc.render.image_settings.quality = 82
    sc.view_settings.view_transform = 'AgX'
    sc.view_settings.look = 'AgX - Medium High Contrast' if night else 'AgX - Base Contrast'
    sc.view_settings.exposure = 0.15 if night else 0.62
    w = bpy.data.worlds.new('w')
    sc.world = w
    w.use_nodes = True
    w.node_tree.nodes['Background'].inputs[0].default_value = hexc('#1a1c22' if night else '#dfe6ee')
    w.node_tree.nodes['Background'].inputs[1].default_value = 0.25 if night else 0.55


def area(loc, target, size, power, color='#ffffff', size_y=None):
    li = bpy.data.lights.new('a', 'AREA')
    li.energy = power
    li.size = size
    if size_y:
        li.shape = 'RECTANGLE'
        li.size_y = size_y
    li.color = hexc(color)[:3]
    o = bpy.data.objects.new('a', li)
    bpy.context.collection.objects.link(o)
    o.location = loc
    o.rotation_euler = (Vector(target) - Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    return o


def sun(direction, power=3.5, angle=1.2, color='#ffe9cf'):
    li = bpy.data.lights.new('s', 'SUN')
    li.energy = power
    li.angle = math.radians(angle)
    li.color = hexc(color)[:3]
    o = bpy.data.objects.new('s', li)
    bpy.context.collection.objects.link(o)
    o.rotation_euler = Vector(direction).to_track_quat('-Z', 'Y').to_euler()
    return o


def cam(loc, target, lens=50, f=4.0, focus=None):
    c = bpy.data.cameras.new('c')
    c.lens = lens
    c.dof.use_dof = True
    c.dof.aperture_fstop = f
    c.dof.focus_distance = (Vector(focus or target) - Vector(loc)).length
    o = bpy.data.objects.new('c', c)
    bpy.context.collection.objects.link(o)
    o.location = loc
    o.rotation_euler = (Vector(target) - Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    bpy.context.scene.camera = o


def cove(m=None, depth=3.0, r=1.4):
    """A floor that rises into a wall."""
    m = m or plaster()
    pts = [(-8.0, 0.0), (depth - r, 0.0)] + [(depth - r + r * math.sin(a), r - r * math.cos(a)) for a in [i / 24 * math.pi / 2 for i in range(1, 25)]] + [(depth, 9.0)]
    verts, faces = [], []
    for x in (-14, 14):
        verts += [(x, y, z) for y, z in pts]
    n = len(pts)
    for i in range(n - 1):
        faces.append((i, n + i, n + i + 1, i + 1))
    me = bpy.data.meshes.new('cove')
    me.from_pydata(verts, [], faces)
    return add(me, 'cove', m)


def studio(m=None, depth=3.0, key=520, side=-1):
    cove(m, depth)
    if night:
        area((3.6 * -side, 1.8, 3.2), (0, 0, 0.6), 1.2, 260, '#ffe2c2')
        area((3.5 * side, -1.5, 3.8), (0, 0, 0.5), 2.0, 150, '#dfe8ff')
    else:
        area((4.2 * side, -2.2, 4.6), (0, 0, 0.4), 2.4, key, '#fff3e2')
        area((-4.5 * side, -3, 2.5), (0, 0, 0.5), 4, 90, '#e6efff')


def window_light(power=None, rows=3, cols=2, loc=(-5.5, -5.0, 5.2), aim=(0.6, 2.0, 1.4), size=2.0):
    """Sunlight through a window that is out of the picture: a grid of shadows on the wall."""
    d = Vector(aim) - Vector(loc)
    sun(d, power or (2.4 if night else 4.2), 0.7, '#ffd9ad' if night else '#fff0da')
    q = d.to_track_quat('-Z', 'Y').to_matrix().to_4x4()
    m = mat('#111111', 1)
    base = Matrix.Translation(Vector(loc)) @ q

    def bar(w, h, x, y):
        o = box((w, h, 0.05), (0, 0, 0), m, bevel=0)
        o.matrix_world = base @ Matrix.Translation((x, y, 0))
    big = 14
    bar(big, big, 0, size + big / 2)
    bar(big, big, 0, -size - big / 2)
    bar(big, big * 3, size * 0.8 + big / 2, 0)
    bar(big, big * 3, -size * 0.8 - big / 2, 0)
    for i in range(1, rows):
        bar(size * 2, 0.09, 0, -size + 2 * size * i / rows)
    for i in range(1, cols):
        bar(0.09, size * 2, -size * 0.8 + 1.6 * size * i / cols, 0)


# ── Objects ────────────────────────────────────────────────────────

def cup(loc, m, coffee=True, s=1.0):
    p = [(0, 0.03), (0.2, 0.03), (0.24, 0.0), (0.27, 0.0), (0.29, 0.04), (0.4, 0.18), (0.46, 0.4), (0.48, 0.58), (0.465, 0.6), (0.45, 0.58), (0.42, 0.4), (0.36, 0.2), (0.25, 0.09), (0, 0.08)]
    lathe([(r * s, z * s) for r, z in p], loc, m)
    x, y, z = loc
    tube([(x + 0.44 * s, y, z + 0.5 * s), (x + 0.66 * s, y, z + 0.56 * s), (x + 0.74 * s, y, z + 0.34 * s), (x + 0.58 * s, y, z + 0.18 * s), (x + 0.38 * s, y, z + 0.2 * s)], 0.04 * s, m)
    if coffee:
        cyl(0.44 * s, 0.01, (x, y, z + 0.5 * s), mat('#2b1409', 0.08, coat=0.6), bevel=0)
    lathe([(0, 0.0), (0.3 * s, 0.0), (0.62 * s, 0.05 * s), (0.78 * s, 0.1 * s), (0.79 * s, 0.12 * s), (0.6 * s, 0.075 * s), (0.3 * s, 0.03 * s), (0, 0.03 * s)], (x, y, z - 0.03 * s), m)


def plate(loc, r, m):
    lathe([(0, 0), (r * 0.6, 0), (r * 0.66, 0.02), (r * 0.98, 0.1), (r, 0.115), (r * 0.98, 0.12), (r * 0.66, 0.05), (r * 0.58, 0.035), (0, 0.035)], loc, m)


def vase(loc, m, s=1.0):
    p = [(0, 0), (0.24, 0), (0.3, 0.03), (0.42, 0.3), (0.45, 0.6), (0.36, 0.95), (0.17, 1.2), (0.14, 1.36), (0.18, 1.46), (0.16, 1.47), (0.12, 1.36), (0.14, 1.2), (0.3, 0.95), (0.38, 0.6), (0, 0.1)]
    lathe([(r * s, z * s) for r, z in p], loc, m)


def branch(root, height, m, lm, leaves=16, lean=0.35, seed=1):
    r = random.Random(seed)
    a = r.uniform(0, 6.28)
    pts = []
    for i in range(7):
        t = i / 6
        pts.append((root[0] + math.cos(a) * lean * t ** 1.5 * height + r.uniform(-.04, .04), root[1] + math.sin(a) * lean * t ** 1.5 * height * 0.6, root[2] + height * t))
    tube(pts, 0.016, m)
    for i in range(leaves):
        t = 0.3 + 0.7 * i / leaves
        k = min(5, int(t * 6))
        p = Vector(pts[k]).lerp(Vector(pts[k + 1]), t * 6 - k)
        leaf(r.uniform(0.28, 0.44) * height / 2, 0.13 * height / 2, lm, p, (r.uniform(0.1, 0.9), r.uniform(-0.4, 0.4), i * 2.4 + r.uniform(-.3, .3)), 0.6)


def bottle(loc, m, cap, r=0.24, h=0.9, neck=0.09):
    lathe([(0, 0), (r * 0.94, 0), (r, 0.03), (r, h - 0.12), (r * 0.9, h - 0.03), (neck, h), (neck, h + 0.06), (0, h + 0.06)], loc, m, sub=1)
    cyl(neck * 1.5, 0.26, (loc[0], loc[1], loc[2] + h + 0.17), cap)


def wineglass(loc, liquid=None, s=1.0):
    g = glass()
    p = [(0, 0), (0.34, 0), (0.35, 0.01), (0.12, 0.04), (0.03, 0.12), (0.025, 0.75), (0.08, 0.84), (0.3, 1.0), (0.4, 1.25), (0.37, 1.55), (0.33, 1.78), (0.32, 1.78), (0.36, 1.55), (0.388, 1.25), (0.29, 1.012), (0.06, 0.87), (0, 0.86)]
    lathe([(r * s, z * s) for r, z in p], loc, g)
    if liquid:
        lathe([(0, 0.87 * s), (0.06 * s, 0.88 * s), (0.285 * s, 1.02 * s), (0.372 * s, 1.2 * s), (0, 1.2 * s)], loc, mat(liquid, 0.0, trans=0.7, ior=1.33), sub=1)


def chair(loc, rot, m, seat=None):
    M = Matrix.Translation(loc) @ Matrix.Rotation(rot, 4, 'Z')

    def part(o):
        o.matrix_world = M @ o.matrix_world
        return o
    bpy.context.view_layer.update()
    for x in (-0.42, 0.42):
        for y in (-0.4, 0.4):
            h = 1.95 if y > 0 else 0.95
            o = cyl(0.032, h, (x, y + (0.05 if y > 0 else 0), h / 2), m, rot=(-0.05 if y > 0 else 0.04, 0, 0))
            bpy.context.view_layer.update()
            part(o)
    for o in (box((0.98, 0.95, 0.07), (0, 0, 0.95), seat or m, bevel=0.03), box((0.86, 0.045, 0.34), (0, 0.5, 1.72), m, bevel=0.02), box((0.8, 0.03, 0.05), (0, -0.4, 0.45), m), box((0.03, 0.8, 0.05), (-0.42, 0, 0.45), m), box((0.03, 0.8, 0.05), (0.42, 0, 0.45), m)):
        bpy.context.view_layer.update()
        part(o)


def gear(r, teeth, h, loc, m, rot=0.0, hole=0.3):
    outer, bm = [], bmesh.new()
    for i in range(teeth):
        a = 2 * math.pi * i / teeth
        s = 2 * math.pi / teeth
        for da, rr in ((-0.27, r), (-0.16, r * 1.13), (0.16, r * 1.13), (0.27, r)):
            outer.append((rr * math.cos(a + da * s), rr * math.sin(a + da * s)))
    n = len(outer)
    inner = [(r * hole * math.cos(2 * math.pi * i / n), r * hole * math.sin(2 * math.pi * i / n)) for i in range(n)]
    vs = [[bm.verts.new((*p, z)) for p in ring] for z in (-h / 2, h / 2) for ring in (outer, inner)]
    for i in range(n):
        j = (i + 1) % n
        bm.faces.new((vs[0][i], vs[1][i], vs[1][j], vs[0][j]))
        bm.faces.new((vs[2][i], vs[2][j], vs[3][j], vs[3][i]))
        bm.faces.new((vs[0][i], vs[0][j], vs[2][j], vs[2][i]))
        bm.faces.new((vs[1][j], vs[1][i], vs[3][i], vs[3][j]))
    me = bpy.data.meshes.new('gear')
    bm.to_mesh(me)
    bm.free()
    o = add(me, 'gear', m, loc, (0, 0, rot), smooth=False)
    b = o.modifiers.new('b', 'BEVEL')
    b.width = 0.015
    b.segments = 2
    b.limit_method = 'ANGLE'
    lathe([(r * hole, h * 0.5), (r * hole * 1.5, h * 0.5), (r * hole * 1.5, h * 0.75), (r * hole, h * 0.75)], loc, m, sub=0)
    return o


def book(w, d, h, loc, rot, cover):
    e = bpy.data.objects.new('e', None)
    bpy.context.collection.objects.link(e)
    e.location, e.rotation_euler = loc, (0, 0, rot)
    pages = mat('#efe6d4', 0.9, bump=0.5, scale=6, stretch=(0.1, 0.1, 90))
    for o in (box((w - 0.06, d - 0.06, h - 0.05), (0.02, 0, 0), pages, bevel=0.004), box((w, d, 0.025), (0, 0, h / 2 - 0.012), cover, bevel=0.01), box((w, d, 0.025), (0, 0, -h / 2 + 0.012), cover, bevel=0.01), box((0.03, d, h), (-w / 2 + 0.01, 0, 0), cover, bevel=0.012)):
        o.parent = e


# ── Scenes ─────────────────────────────────────────────────────────

def folds():
    sheet(lambda x, y: 0.34 * math.sin(2.1 * x + 0.9 * math.sin(0.7 * y + 0.4)) + 0.16 * math.sin(4.7 * x + 1.4 * math.sin(0.9 * y)) + 0.05 * math.sin(9 * x + y), 700, 220, 9, 9, mat(pick('#e9e3d9', '#3b3d44'), 0.42, sheen=0.5))
    area((-5, 1, 2.2), (0, 0, 0), 2.5, 620 if not night else 260, '#fff1dd')
    area((5, -2, 4), (0, 0, 0), 4, 60, '#dce8ff')
    cam((0.6, -3.4, 5.6), (0, 0.1, 0), 50, 22)


def ribbons():
    cove(plaster(pick('#e9e5de', '#1f2024')), 5)
    for i in range(26):
        t = i / 25
        c = mat(pick('#f3efe8', '#34363d'), 0.5, sheen=0.2)
        sheet(lambda x, y, t=t: 0.75 * math.sin(0.9 * x + 2.4 * t) + 0.35 * math.sin(1.7 * x - 1.5 * t), 260, 4, 9, 1.4, c, (0, 1.2 - t * 2.4, 1.6), (math.radians(90) - 0.0, 0, 0), 0.02).scale = (1, 0.04, 1)
    area((-4, -3, 5), (0, 0, 1.5), 1.6, 520 if not night else 230, '#fff0dc')
    area((4, -4, 1.5), (0, 0, 1.5), 4, 60, '#dfe9ff')
    cam((-2.4, -6.2, 3.0), (0.2, 0, 1.5), 50, 5.6)


def layers():
    """Contour plates: a landscape model."""
    from mathutils import noise as nz
    cove(plaster(), 6)
    n = 15
    for k in range(n):
        lvl = k / n
        pts = []
        for i in range(200):
            a = 2 * math.pi * i / 200
            r = 3.4 * (1 - lvl) ** 0.8 + 0.12
            v = Vector((math.cos(a) * 1.1, math.sin(a) * 1.1, lvl * 1.6))
            pts.append((r * (1 + 0.42 * nz.noise(v)) * math.cos(a) + lvl * 0.9, r * (0.8 + 0.42 * nz.noise(v + Vector((5, 1, 0)))) * math.sin(a) + 0.3 * lvl))
        bm = bmesh.new()
        f = bm.faces.new([bm.verts.new((x, y, 0)) for x, y in pts])
        ret = bmesh.ops.extrude_face_region(bm, geom=[f])
        bmesh.ops.translate(bm, vec=(0, 0, 0.1), verts=[g for g in ret['geom'] if isinstance(g, bmesh.types.BMVert)])
        bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
        me = bpy.data.meshes.new('plate')
        bm.to_mesh(me)
        bm.free()
        add(me, 'plate', paper() if k % 5 else wood('#c9a47a', '#a97f55'), (0, 0, k * 0.12), smooth=False)
    area((-5, -1, 3.6), (0, 0, 0.8), 1.2, 620 if not night else 300, '#fff0dc')
    area((4, -5, 5), (0, 0, 0.5), 4, 70, '#dfe9ff')
    cam((-3.6, -6.4, 4.4), (0.3, 0.1, 0.6), 55, 6)


def arches():
    m = plaster(pick('#ece4d8', '#3a3733'))
    box((30, 30, 0.2), (0, 0, -0.1), m, bevel=0)
    for k in range(6):
        y = k * 1.7
        verts, faces = [], []
        N = 40
        prof = [(1.25, 0.0)] + [(1.25 * math.cos(a), 2.6 + 1.25 * math.sin(a)) for a in [math.pi * i / N for i in range(N + 1)]] + [(-1.25, 0.0)]
        out = [(4.5, 0.0)] + [(4.5 - 9 * i / N, 6.0) for i in range(N + 1)] + [(-4.5, 0.0)]
        n = len(prof)
        for yy in (y, y + 0.5):
            verts += [(x, yy, z) for x, z in prof] + [(x, yy, z) for x, z in out]
        for i in range(n - 1):
            faces += [(i, i + 1, n + i + 1, n + i), (2 * n + i, 3 * n + i, 3 * n + i + 1, 2 * n + i + 1), (i, 2 * n + i, 2 * n + i + 1, i + 1)]
        me = bpy.data.meshes.new('arch')
        me.from_pydata(verts, [], faces)
        add(me, 'arch', m, smooth=False)
    box((9, 0.2, 7), (0, 11.5, 3.5), m, bevel=0)
    sun((1.0, 0.45, -0.95), 4.6 if not night else 2.2, 0.8, '#ffe4c0')
    if night:
        area((0, 9.5, 3.5), (0, 0, 1.5), 1.5, 320, '#ffd2a0')
    cam((-0.5, -4.6, 1.7), (0.1, 4, 1.95), 30, 11)


def facade():
    m, g = plaster(pick('#efebe4', '#303237')), mat(pick('#9db4c4', '#10151c'), 0.06, metal=0.4)
    box((16, 0.3, 14), (0, 0.6, 6), g, bevel=0)
    for i in range(34):
        box((0.09, 0.85, 14), (-7.6 + i * 0.46, 0.1, 6), m, bevel=0.01)
    for k in range(7):
        box((16, 1.0, 0.22), (0, 0.15, k * 2.1), m, bevel=0.01)
    if night:
        for i, k in ((5, 1), (6, 1), (14, 2), (15, 2), (21, 1), (9, 3), (26, 3), (27, 3), (18, 4)):
            box((0.4, 0.05, 1.8), (-7.37 + i * 0.46, 0.4, k * 2.1 + 1.05), mat('#ffcf94', 0.5, emit=3.5), bevel=0)
    sun((0.75, 0.55, -0.85), 4.2 if not night else 0.7, 0.6, '#fff0d8' if not night else '#a9c1ff')
    cam((-6.4, -7.5, 1.3), (0.6, 0, 6.0), 32, 11)


def stairs():
    m = plaster(pick('#ece7df', '#35343a'))
    box((20, 0.3, 14), (0, 3.2, 6), m, bevel=0)
    box((20, 20, 0.2), (0, 0, -0.1), m, bevel=0)
    for i in range(16):
        box((2.6, 0.55, 0.14), (-2.8 + i * 0.42, 2.0, 0.35 + i * 0.36), wood('#c39a6c', '#9c7146'), (0, 0, math.pi / 2), 0.015)
    tube([(-3.2, 0.75, 1.7), (4.0, 0.75, 7.9)], 0.028, dark_steel(), smooth=False)
    for i in range(16):
        tube([(-2.8 + i * 0.42, 0.75, 0.35 + i * 0.36), (-2.8 + i * 0.42, 0.75, 2.05 + i * 0.36)], 0.012, dark_steel(), smooth=False)
    window_light(aim=(0.5, 3, 2.4), loc=(-5.5, -5, 6.2), size=2.2)
    if night:
        area((3, -2, 5), (0, 2, 2), 2, 90, '#ffd9ae')
    cam((-1.6, -7.2, 1.9), (0.1, 1.8, 2.3), 38, 8)


def room():
    m = plaster(pick('#ebe4d9', '#39352f'))
    cove(m, 2.6, 0.02)
    chair((-0.9, 0.9, 0), 2.7, wood('#a9764a', '#7f5230'), linen('#d9cdb9'))
    cyl(0.42, 0.05, (1.25, 1.1, 0.92), wood('#b48457', '#8a5f3a'))
    cyl(0.03, 0.9, (1.25, 1.1, 0.45), dark_steel())
    cyl(0.28, 0.03, (1.25, 1.1, 0.015), dark_steel())
    vase((1.25, 1.1, 0.95), ceramic('#d8cbb8'), 0.42)
    for s in range(3):
        branch((1.25, 1.1, 1.5), 1.2, wood('#6b4a2f', '#4f3521'), leafm(), 10, 0.5, 11 + s)
    window_light(aim=(0.4, 2.6, 1.7), size=1.7)
    area((3, -4, 4), (0, 1, 1), 3, 90 if not night else 25, '#e8f0ff')
    cam((0.2, -6.3, 1.7), (0.15, 1.2, 1.25), 46, 5.6)


def door():
    m = plaster(pick('#e9e2d6', '#2d2c30'))
    for x in (-5.8, 5.8):
        box((10, 0.4, 8), (x, 2, 4), m, bevel=0)
    box((1.62, 0.4, 5), (0, 2, 5.7), m, bevel=0)
    box((20, 14, 0.2), (0, 2, -0.1), wood('#b78f66', '#94693f'), bevel=0)
    d = box((1.5, 0.08, 3.16), (0.0, 0, 1.6), wood('#8d6544', '#6d4a2e'), bevel=0.01)
    d.location = (0.8 - 0.62, 2.55, 1.6)
    d.rotation_euler = (0, 0, -0.95)
    area((0.0, 6.5, 3.2), (0, 2, 1.4), 2.6, 900 if not night else 700, '#ffe2b8')
    sun((-0.15, -1.0, -0.62), 3.2, 1.0, '#ffdcae')
    area((-3, -5, 4), (0, 2, 1), 4, 130 if not night else 14, '#e4edff')
    cam((-1.2, -4.6, 1.6), (0.1, 2, 1.55), 40, 5.6)


def stones():
    from mathutils import noise as nz
    sheet(lambda x, y: 0.05 * math.sin(11 * (math.hypot(x - 0.2, y - 0.2)) + 0.8 * nz.noise(Vector((x, y, 0)))) * min(1, max(0, math.hypot(x - 0.2, y - 0.2) - 0.8)), 700, 700, 14, 14, mat(pick('#ddd0bd', '#4b453d'), 0.95, bump=0.4, scale=220))
    z = 0
    for i, (r, h) in enumerate(((0.95, 0.42), (0.72, 0.36), (0.54, 0.3), (0.34, 0.22))):
        ball(r, (0.2 + (-0.06, 0.05, -0.03, 0.03)[i], 0.2, z + h * 0.98), mat(('#8b867e', '#a59d92', '#6f6b66', '#b9b0a4')[i], 0.6, bump=0.2, scale=14, second=('#76716a', '#918a80', '#5c5955', '#a79e92')[i]), (1, 0.88, h / r), (0, 0, i * 0.9), 0.1, i)
        z += h * 1.93
    area((-4, 1.5, 2.6), (0, 0, 0.5), 1.2, 420 if not night else 210, '#ffe9cc')
    area((4, -4, 4), (0, 0, 0), 4, 60, '#dfe9ff')
    cam((-1.2, -7.6, 2.9), (0.5, 0.3, 1.2), 55, 4)


def timber():
    cove(plaster(), 7)
    r = random.Random(3)
    for row in range(6):
        for i in range(9):
            c = r.choice([('#c99a68', '#a87646'), ('#b98a5b', '#946539'), ('#d6ab7c', '#b78753')])
            box((0.46, 5, 0.3), (-2.1 + i * 0.5 + r.uniform(-.015, .015), 1.5 + r.uniform(-0.35, 0.2), 0.16 + row * 0.335), mat(c[0], 0.6, bump=0.25, scale=3, stretch=(9, 0.8, 9), second=c[1], detail=10), bevel=0.012)
    area((-5, -4, 4.5), (0, 0, 1), 1.6, 760 if not night else 330, '#fff0da')
    cam((-3.4, -5.0, 2.2), (0.1, 0.1, 0.95), 55, 5.6)


def furniture():
    cove(plaster(pick('#e6ded1', '#2b2a2c')), 2.6)
    t = wood('#b07c4d', '#875a33')
    box((3.0, 1.2, 0.09), (0, 0.6, 1.45), t, bevel=0.03)
    for x in (-1.3, 1.3):
        for y in (0.15, 1.05):
            cyl(0.045, 1.45, (x, y, 0.72), t, (0.06 * (1 if y < 0.5 else -1), 0.09 * (1 if x < 0 else -1), 0))
    box((2.4, 0.07, 0.13), (0, 0.6, 1.32), t)
    cup((0.7, 0.6, 1.53), ceramic(), True, 0.3)
    vase((-0.7, 0.7, 1.5), ceramic('#c9b8a0'), 0.42)
    branch((-0.7, 0.7, 2.08), 1.0, t, leafm(), 9, 0.4, 4)
    chair((0.5, -0.5, 0), 3.3, t)
    window_light(aim=(0.6, 2.6, 1.9), size=1.7)
    area((4, -4, 4), (0, 0, 1), 3, 110 if not night else 30, '#e6efff')
    cam((-1.0, -6.4, 2.3), (0.05, 0.4, 1.25), 48, 6)


def copper():
    cove(plaster(pick('#e8e4dd', '#1e2024')), 1.0, 0.05)
    c = mat('#c77f56', 0.2, metal=1.0, bump=0.02, scale=30)
    for i in range(5):
        o = 0.42 * i
        pipe([(-6, 0.55, 3.3 - o), (0.2 - o, 0.55, 3.3 - o), (0.2 - o, 0.55, -1)], 0.105, c, 0.35)
        cyl(0.15, 0.24, (-2.0 - 0.0, 0.55, 3.3 - o), steel('#d9a07c', 0.3), (0, math.pi / 2, 0), 0.03)
    pipe([(6, 0.55, 2.5), (1.6, 0.55, 2.5), (1.6, 0.55, -1)], 0.17, steel('#cfd2d6', 0.3), 0.4)
    pipe([(6, 0.55, 1.7), (2.35, 0.55, 1.7), (2.35, 0.55, -1)], 0.105, c, 0.35)
    lathe([(0, 0.0), (0.42, 0.0), (0.44, 0.04), (0.44, 0.12), (0.4, 0.15), (0, 0.15)], (1.6, 0.35, 1.15), mat('#f4f1ea', 0.3), (math.pi / 2, 0, 0), sub=1)
    box((0.02, 0.02, 0.3), (1.64, 0.18, 1.26), mat('#b3271e', 0.4), (0, 0.5, 0))
    area((-3.5, -3.5, 4.2), (0, 0.5, 1.8), 1.0, 380 if not night else 260, '#fff0dc')
    area((4, -3, 1), (0, 0.5, 1.5), 3, 110 if not night else 45, '#dfe9ff')
    cam((0.5, -5.4, 2.0), (0.1, 0.5, 1.85), 48, 5.6)


def gears():
    cove(plaster(pick('#dfdedb', '#17181b')), 6)
    gear(1.25, 28, 0.4, (-0.75, 0.2, 0.25), steel('#d3d5d8', 0.28))
    gear(0.72, 16, 0.5, (1.33, 0.02, 0.28), mat('#c99a5a', 0.28, metal=1.0), 0.2)
    gear(0.95, 22, 0.32, (0.62, 1.9, 0.2), dark_steel(), 0.1)
    for p in ((-0.75, 0.2), (1.33, 0.02), (0.62, 1.9)):
        cyl(0.21, 1.1, (*p, 0.5), steel('#eceded', 0.2), bevel=0.03)
    area((-4, -2, 3.6), (0, 0.4, 0.2), 1.2, 420 if not night else 260, '#fff0dc')
    area((4, 3, 3), (0, 0.4, 0.2), 2, 160 if not night else 120, '#dfe9ff')
    cam((-1.6, -4.4, 3.4), (0.25, 0.55, 0.2), 55, 4)


def cables():
    cove(plaster(pick('#e5e3df', '#16181c')), 1.2, 0.05)
    cols = pick(['#f2f0eb', '#d8d5ce', '#3b3d42', '#c2b7a5'], ['#e8e6e1', '#5b5f68', '#2f3238', '#a48f6d'])
    for i in range(14):
        z = 3.5 - i * 0.24
        k = 0.24 * i
        tube([(-6, 0.7, z), (-2.6, 0.7, z), (-1.2 - k * 0.1, 0.7, z), (0.2, 0.6, z - 0.7 + k * 0.2), (1.2 + k * 0.2, 0.7, z - 1.6 + 0.3 * k), (2.6, 0.7, 2.6 - k * 0.55), (6, 0.7, 2.6 - k * 0.55)], 0.085, mat(cols[i % 4], 0.42, coat=0.2))
    for x in (-3.0, 3.1):
        box((0.12, 0.35, 3.7 if x < 0 else 2.4), (x, 0.7, 1.9 if x < 0 else 1.7), dark_steel())
    area((-3, -4, 4.4), (0, 0.6, 2), 1.2, 420 if not night else 260, '#fff1de')
    area((4, -3, 1), (0, 0.6, 2), 3, 70, '#dfe9ff')
    cam((-0.5, -5.4, 2.4), (0.1, 0.6, 2.0), 50, 5.6)


def lamps():
    cove(plaster(pick('#e7dfd2', '#1d1c1f')), 3.5)
    shade = mat(pick('#f4f0e8', '#26262a'), 0.4)
    for x, z, s, y in ((-1.6, 2.5, 1.0, 0.8), (0.1, 1.9, 1.25, 0.2), (1.85, 2.7, 0.85, 1.0)):
        lathe([(0.05 * s, 0.62 * s), (0.12 * s, 0.6 * s), (0.2 * s, 0.4 * s), (0.62 * s, 0.05 * s), (0.66 * s, 0.0), (0.63 * s, 0.0), (0.58 * s, 0.05 * s), (0.18 * s, 0.37 * s), (0.05 * s, 0.5 * s)], (x, y, z), shade)
        tube([(x, y, z + 0.6 * s), (x, y, 9)], 0.012, mat('#222222', 0.5), smooth=False)
        ball(0.17 * s, (x, y, z + 0.12 * s), mat('#ffe0b0', 0.5, emit=14 if night else 7))
        area((x, y, z), (x, y, 0), 0.6 * s, 36 if night else 22, '#ffd9a3')
    if not night:
        area((-4, -4, 5), (0, 1, 1.5), 3, 330, '#fff3e2')
    else:
        area((-4, -4, 5), (0, 1, 1.5), 3, 30, '#cfdcff')
    cam((0, -6.4, 1.5), (0.05, 0.6, 2.35), 50, 4)


def house():
    cove(plaster(pick('#e6e0d6', '#232427')), 5)
    p = paper(pick('#f7f4ee', '#e4dfd6'))
    box((6.4, 4.4, 0.18), (0, 0.4, 0.09), wood('#c7a076', '#a77b50'), bevel=0.02)

    def gable(w, d, h, loc, rot=0.0):
        x, y = w / 2, d / 2
        v = [(-x, -y, 0), (x, -y, 0), (x, y, 0), (-x, y, 0), (-x, -y, h), (x, -y, h), (x, y, h), (-x, y, h), (0, -y, h + w * 0.48), (0, y, h + w * 0.48)]
        f = [(0, 1, 5, 8, 4), (2, 3, 7, 9, 6), (1, 2, 6, 5), (3, 0, 4, 7), (4, 8, 9, 7), (5, 6, 9, 8)]
        me = bpy.data.meshes.new('g')
        me.from_pydata(v, [], f)
        add(me, 'g', p, loc, (0, 0, rot), smooth=False)
        dk = mat('#2b2e33', 0.15) if not night else mat('#ffcb8a', 0.5, emit=4)
        for wx in (-w * 0.22, w * 0.22):
            o = box((w * 0.2, 0.02, h * 0.62), (0, 0, 0), dk, bevel=0)
            o.matrix_world = Matrix.Translation(loc) @ Matrix.Rotation(rot, 4, 'Z') @ Matrix.Translation((wx, -y - 0.002, h * 0.5))
    gable(1.5, 2.3, 1.1, (-0.8, 0.5, 0.18))
    gable(1.1, 1.6, 0.8, (0.95, 0.2, 0.18))
    for x, y, s in ((2.2, 0.9, 0.42), (2.5, -0.5, 0.3), (-2.3, -0.5, 0.36), (-2.5, 1.2, 0.46)):
        cyl(0.03, s, (x, y, 0.18 + s / 2), wood())
        ball(s, (x, y, 0.18 + s * 1.7), mat('#a9b08f', 0.95, bump=0.8, scale=14), noise=0.1)
    area((-5, -2.4, 4), (0, 0, 0.6), 1.0, 640 if not night else 240, '#ffeed6')
    area((4, -5, 4), (0, 0, 0.5), 4, 70, '#dfe9ff')
    cam((-2.6, -5.6, 2.7), (0.05, 0.3, 0.85), 58, 4.5)


def city():
    m = paper(pick('#f2efe8', '#4a4c52'))
    box((40, 40, 0.1), (0, 0, -0.05), plaster(pick('#e4dfd6', '#1f2125')), bevel=0)
    r = random.Random(12)
    for i in range(-9, 10):
        for j in range(-5, 14):
            if i % 4 == 0 or j % 5 == 0:
                continue
            h = r.uniform(0.3, 1.1) + (r.random() > 0.84) * r.uniform(0.8, 2.4)
            box((0.82, 0.82, h), (i, j, h / 2), wood('#c49a6d', '#a37548') if r.random() > 0.93 else m, bevel=0.015)
    sun((0.8, 0.5, -0.62), 4 if not night else 1.3, 0.7, '#ffe9cc' if not night else '#b7c8ff')
    if night:
        area((3, 3, 1.6), (0, 0, 0), 3, 500, '#ffc88a')
    cam((-4.4, -9.4, 6.2), (0.2, 1.8, 0.3), 50, 7)


def roof():
    m = [mat(c, 0.6, bump=0.15, scale=14, second=d) for c, d in (('#b5654a', '#9a5139'), ('#c27458', '#a55c42'), ('#a65a42', '#8b4833'))] if not night else [mat(c, 0.45, bump=0.12, scale=14) for c in ('#3a3c42', '#44464d', '#313338')]
    verts, faces = [], []
    nx, ny = 16, 12
    for j in range(ny + 1):
        for i in range(nx + 1):
            u, v = i / nx, j / ny
            verts.append(((u - 0.5) * 0.62, (v - 0.5) * 0.95, 0.085 * math.sin(u * 2 * math.pi) + 0.02 * (1 - v)))
    for j in range(ny):
        for i in range(nx):
            a = j * (nx + 1) + i
            faces.append((a, a + 1, a + nx + 2, a + nx + 1))
    tile = bpy.data.meshes.new('tile')
    tile.from_pydata(verts, [], faces)
    for p in tile.polygons:
        p.use_smooth = True
    r = random.Random(5)
    root = bpy.data.objects.new('r', None)
    bpy.context.collection.objects.link(root)
    for j in range(16):
        for i in range(24):
            me = tile.copy()
            o = add(me, 't', r.choice(m), ((i - 12) * 0.6, (j - 5) * 0.72, 0.0), (0.075, 0, r.uniform(-.008, .008)), smooth=False)
            s = o.modifiers.new('s', 'SOLIDIFY')
            s.thickness = 0.035
            o.parent = root
    root.rotation_euler = (0.55, 0, 0)
    sun((0.95, 0.25, -0.5), 4.4 if not night else 2.2, 0.8, '#ffe6c6' if not night else '#c9d6ff')
    cam((-2.8, -5.0, 1.7), (0.1, 0.4, 0.45), 50, 5)


def swatches():
    cove(plaster(), 6)
    cols = ['#f1ece2', '#e2d6c3', '#cdb99b', '#b79b78', '#9c7d5d', '#c9a89a', '#b0816f', '#8c5d4e', '#a9b3a4', '#7f8f7c', '#5b6c5c', '#9fb0ba', '#71899a', '#4a6072', '#3a3f47']
    for i, c in enumerate(cols):
        a = math.radians(-62 + i * 8.8)
        o = box((0.72, 3.0, 0.03), (0, 0, 0), mat(c, 0.6), bevel=0.012)
        o.matrix_world = Matrix.Translation((0, -1.2, 0.03 + i * 0.034)) @ Matrix.Rotation(-a, 4, 'Z') @ Matrix.Translation((0, 1.35, 0))
    cyl(0.07, 0.62, (0, -1.2, 0.3), steel())
    area((-4, 0, 4), (0, 0, 0), 1.6, 480 if not night else 190, '#fff1de')
    area((4, -4, 4), (0, 0, 0), 4, 90 if not night else 30, '#dfe9ff')
    cam((-0.6, -4.8, 4.3), (0.1, 0.25, 0.1), 48, 5.6)


def plant():
    studio(plaster(pick('#e9e3d8', '#232322')), 2.4)
    vase((0, 0.4, 0), ceramic('#cfc1ab' if not night else '#8b7f6e'), 1.05)
    for s in range(6):
        branch((0, 0.4, 1.45), 2.2, wood('#6b4a2f', '#4f3521'), leafm(), 16, 0.42, 21 + s)
    ball(0.3, (1.1, 0.0, 0.3), mat('#b9ad9b', 0.7, bump=0.2, scale=12), (1, 0.9, 0.72), noise=0.1)
    window_light(1.6 if not night else 1.0, aim=(0.3, 2.4, 2.2))
    cam((0.2, -6.6, 1.9), (0.1, 0.4, 1.75), 48, 4)


def leaves():
    r = random.Random(9)
    box((30, 0.2, 30), (0, 4, 0), mat(pick('#cfd8c4', '#10160f'), 1), bevel=0)
    for i in range(150):
        x, z, y = r.uniform(-5, 5), r.uniform(-4, 4), r.uniform(-0.5, 3.2)
        c = r.choice([('#6d8c55', '#486638'), ('#5b7d4a', '#3a5a30'), ('#86a36b', '#5e7d49'), ('#4b6b42', '#304c2a')])
        leaf(r.uniform(1.3, 2.4), r.uniform(0.5, 0.95), mat(c[0], 0.38, second=c[1], scale=2, coat=0.3), (x, y, z), (r.uniform(-0.9, 0.9) + 0.6, r.uniform(-1, 1), r.uniform(0, 6.28)), 0.45)
    area((-4, -4, 6), (0, 1, 0), 2, 900 if not night else 260, '#fff6dc')
    area((4, 3, 5), (0, 1, 0), 2, 500 if not night else 110, '#eaffd8')
    cam((0, -6.5, 0.4), (0, 0.5, 0), 50, 2.8)


def books():
    studio(plaster(pick('#e8e1d5', '#201f21')), 2.6)
    r = random.Random(4)
    z = 0
    for i, c in enumerate(('#5a3d31', '#d8cbb5', '#3f4a52', '#8d7352', '#e6ddcd', '#2f3337')):
        h = r.uniform(0.2, 0.34)
        book(r.uniform(2.0, 2.4), r.uniform(1.4, 1.6), h, (r.uniform(-.08, .08), 0.4, z + h / 2), r.uniform(-0.16, 0.16), mat(c, 0.75, bump=0.12, scale=120))
        z += h
    for i, c in enumerate(('#c3b194', '#4d4037', '#a8a093')):
        book(1.3, 1.8, 0.26, (1.75 + i * 0.29, 0.8, 0.9), 0, mat(c, 0.75, bump=0.12, scale=120))
    for o in list(bpy.data.objects):
        if o.type == 'EMPTY' and o.location.x > 1.5:
            o.rotation_euler = (0, math.pi / 2, 0)
            o.location.z = 0.65
    cup((-0.35, 0.3, z + 0.03), ceramic(), True, 0.42)
    cam((-1.8, -5.6, 1.9), (0.35, 0.4, 0.95), 52, 4)


def desk():
    box((30, 30, 0.2), (0, 0, -0.1), wood('#b98f64', '#96693f') if not night else wood('#4a3524', '#352416'), bevel=0)
    for i, (x, y, a) in enumerate(((-0.5, 0.35, 0.12), (-0.42, 0.3, 0.05), (-0.45, 0.32, -0.04))):
        box((2.1, 2.9, 0.012), (x, y, 0.012 + i * 0.014), mat('#f7f5ef', 0.8), (0, 0, a), 0.002)
    ink = mat('#9b978e', 0.8)
    for k in range(11):
        w = 1.5 if k % 4 != 3 else 0.9
        box((w, 0.035, 0.003), (-0.5 - (1.5 - w) / 2 - 0.02 + 0.04 * (1.3 - k * 0.2), 1.35 - k * 0.2, 0.048), ink, (0, 0, -0.04), 0)
    body = mat('#1d1f24', 0.22, coat=0.8)
    M = Matrix.Translation((0.3, -0.55, 0.13)) @ Matrix.Rotation(0.75, 4, 'Z') @ Matrix.Rotation(math.pi / 2, 4, 'Y')
    for o in (lathe([(0, -0.85), (0.05, -0.84), (0.075, -0.4), (0.082, 0.2), (0.07, 0.5), (0.03, 0.72), (0, 0.72)], (0, 0, 0), body), lathe([(0.079, -0.02), (0.088, 0.0), (0.079, 0.02)], (0, 0, 0), mat('#d8b26a', 0.2, metal=1)), lathe([(0.03, 0.68), (0.045, 0.74), (0.0, 0.95)], (0, 0, 0), mat('#d8b26a', 0.2, metal=1), sub=1)):
        o.matrix_world = M
    book(1.5, 2.1, 0.2, (1.75, 0.5, 0.1), 0.1, mat(pick('#3f4a45', '#26302c'), 0.7, bump=0.15, scale=140))
    cup((1.7, -1.2, 0.03), ceramic(), True, 0.7)
    sun((0.8, 0.5, -0.75), 3.2 if not night else 1.0, 1.4, '#ffecd2')
    if night:
        area((-2, 3, 3), (0, 0, 0), 1, 120, '#ffcf96')
    cam((-0.3, -4.0, 5.0), (0.25, 0.05, 0), 46, 5.6)


def columns():
    m = plaster(pick('#e9e2d5', '#4a4844'))
    box((40, 40, 0.3), (0, 0, -0.15), m, bevel=0)
    box((40, 0.3, 14), (0, 7, 7), m, bevel=0)
    for i in range(9):
        verts = []
        N, fl = 160, 20
        prof = [(0.62, 0.55), (0.6, 2.5), (0.52, 6.6)]
        me = bpy.data.meshes.new('col')
        fs = []
        for r, z in prof:
            for k in range(N):
                a = 2 * math.pi * k / N
                rr = r * (1 - 0.075 * abs(math.sin(a * fl / 2)) ** 0.7)
                verts.append((rr * math.cos(a), rr * math.sin(a), z))
        for l in range(2):
            for k in range(N):
                fs.append((l * N + k, l * N + (k + 1) % N, (l + 1) * N + (k + 1) % N, (l + 1) * N + k))
        me.from_pydata(verts, [], fs)
        x, y = -3.3 + i * 1.05, 0.2 + i * 1.9 - 1.5
        add(me, 'col', m, (x, 0, 0) if False else (-2.0 + (i % 9) * 2.1 - 1.2, 1.5, 0), smooth=False)
        lathe([(0, 0), (0.86, 0), (0.86, 0.18), (0.8, 0.2), (0.82, 0.32), (0.7, 0.4), (0.7, 0.5), (0.62, 0.56), (0, 0.56)], (-2.0 + i * 2.1 - 1.2, 1.5, 0), m, sub=1)
    box((40, 1.8, 1.2), (0, 1.5, 7.2), m, bevel=0.03)
    for s in range(4):
        box((40, 1.2, 0.16), (0, 0.0 - s * 0.42, -0.08 - s * 0.16), m, bevel=0.02)
    sun((0.9, 0.7, -0.65), 4.3 if not night else 1.4, 0.7, '#ffe6c4')
    if night:
        for i in range(5):
            area((-2.2 + i * 2.1, 3.4, 0.4), (-2.2 + i * 2.1, 2, 6), 0.5, 120, '#ffc88e')
    cam((-4.6, -4.6, 1.5), (1.0, 1.5, 2.5), 34, 8)


def spheres():
    cove(plaster(pick('#e8edf0', '#14171c')), 3)
    g = mat('#ffffff', 0.18, trans=1.0, ior=1.3)
    for r, x, y, m in ((1.0, -0.5, 0.6, g), (0.55, 0.95, 0.0, ceramic(pick('#ffffff', '#cfd3d8'))), (0.34, 0.15, -0.75, glass('#ffffff')), (0.24, 1.6, -0.55, steel('#e6e9ec', 0.12)), (0.7, 1.9, 1.3, mat(pick('#c9d8df', '#33404a'), 0.5)), (0.18, -1.25, -0.6, mat(pick('#c9d8df', '#5d7482'), 0.4))):
        ball(r, (x, y, r), m)
    area((-4, -1, 4.2), (0, 0, 0.6), 1.8, 430 if not night else 200, '#fff6ea')
    area((4, 1.5, 2.5), (0, 0, 0.6), 2, 200 if not night else 170, '#d5e6ff')
    cam((0.2, -5.8, 1.9), (0.3, 0.2, 0.75), 52, 3.5)


def water():
    def h(x, y):
        d1, d2 = math.hypot(x + 0.7, y - 0.4), math.hypot(x - 2.6, y - 2.4)
        return 0.05 * math.sin(9 * d1) * math.exp(-0.42 * d1) + 0.03 * math.sin(12 * d2) * math.exp(-0.7 * d2)
    sheet(h, 800, 800, 16, 16, mat(pick('#b9d3da', '#0d1a20'), 0.03, metal=0.0, coat=1.0, ior=1.33))
    area((0, 9, 5), (0, 0, 0), 7, 2400 if not night else 700, '#fff1de')
    area((-6, 2, 5), (0, 0, 0), 2, 300 if not night else 160, '#ffd8b0' if night else '#eaf4ff')
    cam((-0.4, -5.4, 2.6), (-0.1, 0.4, 0), 48, 5.6)


def bottles():
    cove(plaster(pick('#eadfd4', '#241f1e')), 2.4)
    st = mat(pick('#d9cbb9', '#3a332e'), 0.8, bump=0.25, scale=9, second=pick('#c9b8a3', '#2c2623'))
    cyl(1.5, 0.3, (0.2, 0.4, 0.15), st, bevel=0.03)
    cyl(0.75, 0.62, (1.0, 0.7, 0.61), st, bevel=0.03)
    cap = mat('#c9a878', 0.3, metal=1.0)
    bottle((-0.35, 0.3, 0.3), mat('#f3ebe1', 0.35, trans=0.25), cap, 0.27, 1.05)
    bottle((0.3, -0.1, 0.3), glass('#e8c9a4', 0.05), mat('#23211f', 0.4), 0.2, 0.7)
    lathe([(0, 0), (0.33, 0), (0.35, 0.03), (0.35, 0.3), (0, 0.3)], (-0.75, -0.35, 0.3), mat('#f3ebe1', 0.3, trans=0.2), sub=1)
    cyl(0.36, 0.13, (-0.75, -0.35, 0.67), cap, bevel=0.02)
    bottle((1.0, 0.7, 0.92), mat('#d9b9a4', 0.32), cap, 0.24, 0.85)
    branch((1.8, 1.0, 0), 2.4, wood('#6b4a2f', '#4f3521'), leafm(), 14, 0.25, 5)
    window_light(3.4 if not night else 1.8, aim=(0.3, 2.4, 1.6), size=1.8)
    area((3.5, -3.5, 3), (0, 0.4, 0.6), 2.4, 130 if not night else 60, '#ffece0')
    cam((-0.7, -5.4, 1.6), (0.25, 0.3, 0.95), 52, 4)


def towels():
    cove(plaster(pick('#e8e1d6', '#28241f')), 2.4)
    t = mat(pick('#f2ece2', '#c9bda9'), 1, bump=0.8, scale=70, sheen=0.6)
    box((9, 3.5, 0.3), (0, 0.6, 0.15), wood('#a97c52', '#855a36'), bevel=0.02)
    for x, z in ((-0.75, 0.62), (0.0, 0.62), (-0.375, 1.17)):
        o = cyl(0.33, 1.5, (x - 0.2, 0.8, z), t, (math.pi / 2, 0, 0), 0.08)
        tube([(x - 0.2 + (0.31 - 0.028 * k / 6) * math.cos(k * 0.5) * (1 - k / 52), 0.045, z + (0.31 - 0.028 * k / 6) * math.sin(k * 0.5) * (1 - k / 52)) for k in range(46)], 0.022, t)
    cyl(0.26, 0.55, (1.1, 0.5, 0.57), mat('#efe3cf', 0.5, trans=0.1), bevel=0.04)
    ball(0.045, (1.1, 0.5, 0.96), mat('#ffb55a', 0.5, emit=26), (0.7, 0.7, 1.9))
    area((1.1, 0.4, 1.05), (0.4, 0.4, 0.4), 0.1, 6 if not night else 18, '#ffb869')
    for i, (x, y, r) in enumerate(((1.75, 0.1, 0.26), (2.15, 0.35, 0.2), (1.9, -0.25, 0.14))):
        ball(r, (x, y, 0.3 + r * 0.6), mat('#4b4845', 0.5, bump=0.1, scale=20), (1, 0.85, 0.6), noise=0.08, seed=i)
    area((-4, -2.4, 4), (0, 0.4, 0.6), 1.8, 480 if not night else 90, '#fff0dc')
    cam((-0.5, -5.2, 1.9), (0.45, 0.4, 0.75), 52, 4)


def weights():
    studio(plaster(pick('#dcdad6', '#17181a')), 3.2)
    ir = mat('#2b2d31', 0.5, metal=0.6, bump=0.25, scale=60)
    ball(0.62, (-0.9, 0.5, 0.58), ir, (1, 1, 0.92))
    tube([(-1.3, 0.5, 0.95), (-1.38, 0.5, 1.5), (-0.9, 0.5, 1.78), (-0.42, 0.5, 1.5), (-0.5, 0.5, 0.95)], 0.09, ir)
    for y, a in ((0.1, 0.25), (1.2, 0.12)):
        M = Matrix.Translation((1.0, y, 0.42)) @ Matrix.Rotation(a, 4, 'Z') @ Matrix.Rotation(math.pi / 2, 4, 'Y')
        parts = [cyl(0.075, 1.5, (0, 0, 0), steel('#cfd1d4', 0.3), bevel=0.01)] + [cyl(r, h, (0, 0, z), ir, bevel=0.04, seg=8 if r > .4 else 96) for z, r, h in ((-0.62, 0.45, 0.36), (0.62, 0.45, 0.36))]
        bpy.context.view_layer.update()
        for o in parts:
            o.matrix_world = M @ o.matrix_world
    cam((-0.8, -5.4, 1.5), (0.1, 0.4, 0.7), 52, 4)


def mat_roll():
    cove(plaster(pick('#e9e4db', '#24262a')), 2.6, 0.02)
    box((20, 12, 0.1), (0, -1, -0.03), wood('#c6a279', '#a57d53'), bevel=0)
    m = mat(pick('#8fa395', '#53645b'), 0.9, bump=0.4, scale=90)
    pts = [(-1.0 + (0.36 * (1 - k / 70)) * math.cos(k * 0.36), 0.42 + (0.36 * (1 - k / 70)) * math.sin(k * 0.36)) for k in range(56)]
    verts, faces = [], []
    for x, z in pts:
        verts += [(x, -0.7, z), (x, 1.5, z)]
    for i in range(len(pts) - 1):
        faces.append((2 * i, 2 * i + 1, 2 * i + 3, 2 * i + 2))
    me = bpy.data.meshes.new('roll')
    me.from_pydata(verts, [], faces)
    o = add(me, 'roll', m)
    o.modifiers.new('s', 'SOLIDIFY').thickness = 0.03
    o.rotation_euler = (0, 0, -0.35)
    box((3.6, 1.9, 0.035), (0.9, 0.3, 0.045), m, (0, 0, -0.35 + math.pi / 2 - math.pi / 2), 0.012)
    box((0.85, 0.42, 0.55), (1.5, 0.8, 0.34), mat('#c9a77d', 0.85, bump=0.3, scale=60), (0, 0, 0.3), 0.04)
    ball(0.42, (0.6, 1.3, 0.48), mat(pick('#e9e1d4', '#b8ae9f'), 0.6))
    window_light(4 if not night else 2, aim=(0.4, 2.6, 1.0), size=1.8)
    area((4, -4, 4), (0, 0, 0.5), 3, 120 if not night else 35, '#e6efff')
    cam((-1.3, -5.4, 2.1), (0.25, 0.4, 0.45), 48, 5)


def strands():
    r = random.Random(2)
    box((30, 0.2, 30), (0, 2, 0), mat(pick('#e6dbcd', '#15110f'), 1), bevel=0)
    ms = [mat(c, 0.32, coat=0.4) for c in (('#8a5a38', '#a36f47', '#6d4427', '#b98556') if not night else ('#4a2f1f', '#5e3d29', '#332015', '#75503a'))]
    for i in range(1100):
        u = r.random()
        z = (u - 0.5) * 3.4
        y = r.uniform(-0.3, 0.5)
        j = r.uniform(-.05, .05)
        pts = [(-6 + k * 1.2, y + 0.45 * math.sin(k * 0.8 + u * 2.2), z * (0.72 + 0.34 * math.sin(k * 0.55 + 0.6)) + 0.8 * math.sin(k * 0.62 + u * 0.8) + j * math.sin(k * 1.3 + i)) for k in range(11)]
        tube(pts, r.uniform(0.008, 0.017), ms[i % 4], res=8).data.bevel_resolution = 2
    area((-3, -5, 5), (0, 0, 0), 1.6, 760 if not night else 420, '#fff0dc')
    area((4, -3, -2), (0, 0, 0), 2, 160, '#ffe2cc')
    cam((0, -7, 0.2), (0, 0, 0.05), 60, 4)


def coffee():
    box((30, 30, 0.2), (0, 0, -0.13), wood('#a87a52', '#825736') if not night else wood('#4c3423', '#352214'), bevel=0)
    cup((-0.35, 0.15, 0.03), ceramic(), True, 1.25)
    bean = mat('#4a2917', 0.4, coat=0.3)
    r = random.Random(8)
    for i in range(46):
        a, d = r.uniform(-0.6, 1.1), r.uniform(1.4, 2.6)
        x, y = -0.35 + d * math.cos(a), 0.15 - d * math.sin(a) * 0.75
        ball(0.1, (x, y, 0.035), bean, (1.25, 0.85, 0.62), (r.uniform(-.4, .4), r.uniform(-.3, .3), r.uniform(0, 6)))
    box((2.0, 2.6, 0.012), (-2.1, 0.9, -0.02), linen('#d8ccb9'), (0, 0, 0.4), 0.004)
    sun((0.9, 0.55, -0.6), 3.6 if not night else 1.0, 1.0, '#ffe6c2')
    area((-3, 3, 3), (0, 0, 0.4), 1.4, 120 if not night else 170, '#ffdcae')
    cam((-1.0, -4.2, 2.7), (0.0, 0.05, 0.25), 52, 3.2)


def table():
    box((30, 30, 0.2), (0, 0, -0.1), linen(pick('#ebe5da', '#2c2927')), bevel=0)
    c = ceramic(pick('#f4f0e8', '#3a3a3d'))
    plate((0, 0, 0), 1.45, c)
    plate((0, 0, 0.05), 1.0, ceramic(pick('#ddd2c1', '#c9beac')))
    g = mat('#cdae74', 0.22, metal=1.0)
    for x in (-1.85, -2.1):
        box((0.06, 1.35, 0.03), (x, -0.25, 0.03), g, bevel=0.012)
        box((0.17, 0.12, 0.025), (x, 0.42, 0.03), g, bevel=0.02)
        for k in range(4):
            box((0.026, 0.4, 0.02), (x - 0.065 + k * 0.043, 0.66, 0.03), g, bevel=0.006)
    box((0.07, 1.0, 0.035), (1.85, -0.4, 0.03), g, bevel=0.012)
    box((0.13, 1.0, 0.02), (1.87, 0.55, 0.03), g, bevel=0.03)
    o = sheet(lambda x, y: 0.05 * math.sin(6 * x) + 0.02 * math.sin(9 * y), 120, 120, 0.8, 1.5, linen(pick('#b9ab96', '#6b6257')), (0, 0, 0.17), (0, 0, 0.12), 0.02)
    branch((0.0, -0.5, 0.26), 0.9, wood('#6b4a2f', '#4f3521'), leafm(), 9, 0.05, 3)
    for q in bpy.data.objects:
        pass
    wineglass((1.75, 1.75, 0), '#6d1423', 0.95)
    wineglass((2.55, 1.4, 0), None, 0.8)
    sun((0.8, 0.55, -0.7), 3.0 if not night else 0.5, 1.6, '#ffecd0')
    if night:
        area((-1, 2.5, 3.2), (0, 0, 0), 0.8, 170, '#ffc98c')
    cam((-0.5, -4.6, 4.0), (0.3, 0.35, 0.2), 45, 4.5)


def glasses():
    cove(plaster(pick('#ddd2c4', '#151213')), 3)
    box((14, 4, 0.2), (0, 0.6, -0.1), mat(pick('#5a4132', '#1d1512'), 0.15, coat=0.7), bevel=0.02)
    for x, y, l, s in ((-1.3, 0.8, '#7a1828', 1.1), (0.1, 0.2, '#d59a3c', 1.0), (1.35, 0.9, '#7a1828', 1.05)):
        wineglass((x, y, 0), l, s)
    for x in range(9):
        ball(r=0.16 + 0.05 * (x % 3), loc=(-3.4 + x * 0.85, 2.7, 1.2 + 0.5 * ((x * 7) % 4)), m=mat('#ffc27a', 0.5, emit=10 if night else 4))
    area((3.5, 2.0, 3), (0, 0.4, 1), 1.0, 240 if night else 420, '#ffd6a4')
    area((-4, -1.5, 3), (0, 0.4, 1), 1.4, 90 if night else 330, '#dfe9ff')
    cam((0, -5.8, 1.25), (0.05, 0.4, 1.05), 55, 1.8, (0.1, 0.2, 1))


def bread():
    box((30, 30, 0.2), (0, 0, -0.1), wood('#8f6846', '#6c4a2e') if not night else wood('#3d2a1c', '#291a10'), bevel=0)
    crust = lambda s: mat('#c07c3c', 0.65, bump=0.6, scale=9 + s, second='#7f451c', detail=9)
    sheet(lambda x, y: 0.03 * math.sin(3 * x + y) + 0.02 * math.sin(7 * y), 100, 100, 3.6, 2.6, linen('#e3d9c6'), (0.1, 0.1, 0.055), (0, 0, 0.3), 0.01)
    for i, (x, y, r, sc, a) in enumerate(((-0.45, 0.45, 0.85, (1.25, 0.82, 0.56), 0.3), (0.95, -0.1, 0.55, (1, 0.95, 0.68), 1.2), (0.55, 1.2, 0.5, (1, 1, 0.66), 0.2))):
        ball(r, (x, y, r * sc[2] * 0.92), crust(i), sc, (0, 0, a), 0.09, i)
        fl = mat('#ead9bd', 0.95)
        for k in range(3):
            t = -0.3 + 0.3 * k
            ca, sa = math.cos(a), math.sin(a)
            pts = []
            for q in range(7):
                v = -0.5 + q / 6
                px, py = t * r * sc[0], v * r * sc[1] * 1.1
                pz = r * sc[2] * math.sqrt(max(0.02, 1 - (px / (r * sc[0])) ** 2 - (py / (r * sc[1])) ** 2))
                pts.append((x + ca * px - sa * py, y + sa * px + ca * py, r * sc[2] * 0.92 + pz * 1.0))
            tube(pts, 0.035 * r, fl)
    r = random.Random(1)
    for i in range(16):
        a = r.uniform(-0.25, 0.25) - 0.5
        tube([(-2.6 + i * 0.05, -0.9 - i * 0.02, 0.04 + i * 0.004), (-1.2, -0.95 + r.uniform(-.1, .1), 0.07), (0.1, -0.95 + r.uniform(-.25, .25), 0.09)], 0.012, mat('#d8b26c', 0.7))
        ball(0.05, (0.2 + r.uniform(-.1, .3), -0.95 + r.uniform(-.3, .3), 0.09), mat('#d8b26c', 0.7), (3.4, 0.9, 0.9), (0, 0, r.uniform(-.3, .3)))
    sun((0.9, 0.4, -0.6), 3.4 if not night else 0.8, 1.2, '#ffe4be')
    if night:
        area((-2, 2.5, 3), (0, 0.3, 0.3), 1, 200, '#ffc98c')
    cam((-0.9, -4.6, 2.9), (0.15, 0.25, 0.3), 50, 3.8)


def bed():
    cove(plaster(pick('#e7dfd3', '#2c2a2c')), 3.0, 0.02)
    lin = lambda c: mat(c, 0.95, bump=0.25, scale=6, sheen=0.4)
    box((5.4, 0.18, 2.3), (0, 2.75, 1.15), linen(pick('#c4b49d', '#54493c')), bevel=0.08)
    box((4.6, 4.8, 0.8), (0, 0.4, 0.4), lin('#efe9df'), bevel=0.18, seg=8)
    from mathutils import noise as nz
    sheet(lambda x, y: 0.12 * nz.noise(Vector((x * 1.4, y * 0.9, 1))) + 0.07 * nz.noise(Vector((x * 3, y * 2.2, 4))), 260, 260, 4.9, 3.0, lin(pick('#f5f1e9', '#d8d1c5')), (0, -0.7, 0.93), (0, 0, 0), 0.05)
    for x, y, z, w, c, t in ((-1.05, 2.1, 1.28, 1.75, '#f7f3ec', 0.9), (1.05, 2.1, 1.28, 1.75, '#f7f3ec', 0.9), (0.0, 1.6, 1.24, 1.25, '#b9a68c', 0.85)):
        o = box((w, 0.55, 0.95), (x, y, z), lin(c), (-0.35, 0, 0), 0.26, 10)
    cyl(0.4, 0.06, (3.1, 1.9, 0.95), wood())
    cyl(0.04, 0.95, (3.1, 1.9, 0.47), dark_steel())
    lathe([(0.2, 0.35), (0.34, 0.0), (0.33, 0.0), (0.19, 0.35)], (3.1, 1.9, 1.35), mat('#ffe6c4', 0.7, emit=2.2 if night else 0.8), sub=1)
    cyl(0.03, 0.4, (3.1, 1.9, 1.17), mat('#c9a878', 0.3, metal=1))
    area((3.1, 1.6, 1.4), (2, 2, 1), 0.4, 16 if not night else 45, '#ffcf94')
    window_light(3.6 if not night else 0.9, aim=(0.2, 2.8, 1.5), size=1.9)
    area((-4, -4, 5), (0, 0, 0.6), 3, 170 if not night else 22, '#eef3ff')
    cam((-0.6, -5.6, 2.5), (0.35, 1.1, 1.05), 40, 5)


def screen_mat(seed=0, dark=False):
    """An abstract interface: light on glass."""
    m = bpy.data.materials.new('ui')
    m.use_nodes = True
    b = m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = hexc('#0c0e13')
    b.inputs['Roughness'].default_value = 0.1
    return m


def ui(o_w, o_h, M, seed=1):
    """Panels of an interface as thin glowing cards in the plane of a screen."""
    r = random.Random(seed)

    def card(x, y, w, h, c, e, d=0.002):
        o = box((w, h, 0.002), (0, 0, 0), mat(c, 0.6, emit=e), bevel=0)
        o.matrix_world = M @ Matrix.Translation((x, y, d))
    card(0, 0, o_w, o_h, '#f4f5f7', 0.9, 0.001)
    card(-o_w * 0.4, 0, o_w * 0.2, o_h, '#e4e7ec', 0.9, 0.003)
    for k in range(6):
        card(-o_w * 0.4, o_h * (0.34 - k * 0.1), o_w * 0.13, o_h * 0.024, '#9aa3b2' if k else '#2f3744', 0.7, 0.006)
    for k in range(3):
        card(-o_w * 0.17 + k * o_w * 0.25, o_h * 0.3, o_w * 0.22, o_h * 0.22, '#ffffff', 1.0, 0.004)
        card(-o_w * 0.215 + k * o_w * 0.25, o_h * 0.33, o_w * 0.09, o_h * 0.05, '#39424f', 0.7, 0.007)
        card(-o_w * 0.2 + k * o_w * 0.25, o_h * 0.25, o_w * 0.12, o_h * 0.02, '#b4bbc7', 0.8, 0.007)
    card(o_w * 0.08, -o_h * 0.13, o_w * 0.72, o_h * 0.52, '#ffffff', 1.0, 0.004)
    for k in range(14):
        h = o_h * (0.08 + 0.3 * (0.5 + 0.4 * math.sin(k * 0.7 + seed)) + r.uniform(0, 0.04))
        card(-o_w * 0.22 + k * o_w * 0.046, -o_h * 0.36 + h / 2, o_w * 0.026, h, '#5e7690' if k % 5 != 3 else '#26303d', 0.75, 0.007)


def laptop():
    studio(plaster(pick('#e6e6e6', '#17181c')), 3.0, 430)
    al = steel('#c9cbce', 0.38) if not night else steel('#6d7076', 0.35)
    box((3.4, 2.3, 0.09), (0, 0, 0.06), al, bevel=0.03, seg=5)
    k = mat('#1e2024', 0.6)
    for j in range(5):
        for i in range(13):
            box((0.2, 0.17, 0.02), (-1.44 + i * 0.24, 0.78 - j * 0.22, 0.112), k, bevel=0.012)
    box((1.15, 0.72, 0.004), (0, -0.62, 0.107), steel('#bfc1c4', 0.45), bevel=0.002)
    M = Matrix.Translation((0, 1.16, 0.1)) @ Matrix.Rotation(math.radians(108), 4, 'X')
    lid = box((3.4, 2.24, 0.06), (0, 0, 0), al, bevel=0.03, seg=5)
    lid.matrix_world = M @ Matrix.Translation((0, 1.12, -0.03))
    b = box((3.28, 2.12, 0.004), (0, 0, 0), mat('#0a0b0d', 0.1), bevel=0.0)
    b.matrix_world = M @ Matrix.Translation((0, 1.12, 0.001))
    ui(3.14, 1.96, M @ Matrix.Translation((0, 1.13, 0.004)), 3)
    cam((-2.4, -5.0, 2.5), (0.1, 0.55, 0.95), 50, 5)


def phone():
    cove(plaster(pick('#e4e4e6', '#15161a')), 3.2)
    for x, y, a, tilt, s in ((-0.75, 0.2, 0.35, 0.0, 2), (0.85, 0.7, -0.28, 0.0, 5)):
        M = Matrix.Translation((x, y, 1.55)) @ Matrix.Rotation(a, 4, 'Z') @ Matrix.Rotation(math.radians(82), 4, 'X')
        bpy.context.view_layer.update()
        o = box((1.42, 2.95, 0.14), (0, 0, 0), steel('#3b3d42', 0.3), bevel=0.069, seg=8)
        o.matrix_world = M
        r = random.Random(s)

        def card(cx, cy, w, h, c, e=1.0, d=0.076):
            q = box((w, h, 0.003), (0, 0, 0), mat(c, 0.5, emit=e), bevel=0.0)
            q.matrix_world = M @ Matrix.Translation((cx, cy, d))
        card(0, 0, 1.3, 2.8, '#f5f5f7', 0.95, 0.0715)
        card(0, 0.62, 1.16, 1.1, '#64798f', 0.7)
        card(-0.2, 0.32, 0.6, 0.09, '#ffffff', 1.1, 0.079)
        card(-0.3, 0.17, 0.4, 0.05, '#d5dde5', 1.0, 0.079)
        for k in range(3):
            card(0, -0.18 - k * 0.38, 1.16, 0.32, '#ffffff', 1.05)
            card(-0.42, -0.18 - k * 0.38, 0.2, 0.2, ('#c9b79c', '#8fa3b5', '#a9b59d')[k], 0.8, 0.079)
            card(0.05, -0.13 - k * 0.38, 0.55, 0.045, '#3b434f', 0.7, 0.079)
            card(-0.02, -0.23 - k * 0.38, 0.4, 0.035, '#aeb6c2', 0.8, 0.079)
        card(0, -1.32, 0.42, 0.025, '#1d2025', 0.5)
    cyl(2.2, 0.12, (0.05, 0.5, 0.06), plaster(pick('#f1f0ee', '#26282e')), bevel=0.03)
    area((-4, -2.5, 4.5), (0, 0.4, 1.4), 2, 430 if not night else 150, '#fff4e6')
    area((4, 1.5, 3), (0, 0.4, 1.4), 1.6, 220 if not night else 190, '#d9e6ff')
    cam((-0.3, -6.6, 1.9), (0.05, 0.4, 1.5), 55, 5)


def servers():
    box((30, 30, 0.2), (0, 0, -0.1), mat(pick('#cfd2d6', '#0d0f13'), 0.12), bevel=0)
    fr = mat(pick('#d9dbde', '#15171c'), 0.4, metal=0.3)
    un = mat(pick('#3a3e45', '#0b0d11'), 0.4, metal=0.5)
    r = random.Random(6)
    for side in (-1, 1):
        for k in range(7):
            y = -2 + k * 1.75
            box((1.5, 1.7, 5), (side * 2.0, y, 2.5), fr, bevel=0.02)
            for u in range(22):
                z = 0.35 + u * 0.205
                box((0.05, 1.5, 0.17), (side * 1.25, y, z), un, bevel=0.008)
                for d in range(3):
                    if r.random() > 0.35:
                        box((0.01, 0.035, 0.03), (side * 1.22, y - 0.6 + d * 0.07, z), mat(r.choice(['#7fd0ff', '#8affc4', '#ffffff']), 0.5, emit=9), bevel=0)
    for k in range(6):
        box((0.5, 1.3, 0.04), (0, -2 + k * 2.2, 5.2), mat('#ffffff', 0.5, emit=9 if not night else 2.5), bevel=0)
    box((9, 0.1, 6), (0, 11, 3), mat(pick('#f0f2f5', '#1a222e'), 0.6, emit=0.5), bevel=0)
    area((0, -4, 5), (0, 2, 1), 2, 140 if not night else 25, '#dfeaff')
    cam((0.2, -5.2, 1.7), (0, 3, 1.95), 30, 8)


def parcels():
    studio(plaster(pick('#e5e0d8', '#212226')), 3.4)
    r = random.Random(3)
    tape = mat('#d9c39c', 0.3, coat=0.4)

    def parcel(w, d, h, x, y, z, a):
        k = mat(r.choice(['#c19a6b', '#b88f60', '#caa67a']), 0.85, bump=0.12, scale=50)
        e = bpy.data.objects.new('e', None)
        bpy.context.collection.objects.link(e)
        e.location, e.rotation_euler = (x, y, z + h / 2), (0, 0, a)
        for o in (box((w, d, h), (0, 0, 0), k, bevel=0.02), box((0.16, d + 0.006, h + 0.006), (0, 0, 0), tape, bevel=0.02), box((w * 0.3, 0.006, h * 0.34), (-w * 0.3, -d / 2 - 0.002, -h * 0.05), mat('#f7f5f0', 0.7), bevel=0)):
            o.parent = e
    parcel(1.7, 1.4, 1.1, -0.7, 0.8, 0, 0.12)
    parcel(1.3, 1.2, 0.85, 0.95, 0.6, 0, -0.2)
    parcel(1.2, 1.0, 0.75, -0.6, 0.8, 1.1, -0.1)
    parcel(0.8, 0.7, 0.5, 0.9, 0.6, 0.85, 0.3)
    parcel(0.6, 0.55, 0.42, 0.3, -0.55, 0, 0.5)
    cam((-1.9, -5.6, 2.1), (0.1, 0.45, 0.85), 50, 5)


def robot():
    studio(plaster(pick('#dfdfdd', '#16181c')), 3.4)
    w, d = mat(pick('#f0f0ee', '#c9ccd0'), 0.3, coat=0.5), mat('#2c2f34', 0.45)
    cyl(0.75, 0.3, (-0.9, 0.6, 0.15), d, bevel=0.04)
    cyl(0.52, 0.75, (-0.9, 0.6, 0.65), w, bevel=0.08)
    J = [Vector((-0.9, 0.6, 1.15)), Vector((-0.35, 0.6, 2.85)), Vector((1.25, 0.6, 2.35)), Vector((1.6, 0.6, 1.55))]
    for a, b, r in ((0, 1, 0.3), (1, 2, 0.24), (2, 3, 0.15)):
        v = J[b] - J[a]
        o = cyl(r, v.length, tuple((J[a] + J[b]) / 2), w, bevel=0.05, r2=r * 0.86)
        o.rotation_euler = v.to_track_quat('Z', 'Y').to_euler()
    for p, r in ((J[0], 0.42), (J[1], 0.38), (J[2], 0.27)):
        cyl(r, r * 2.1, tuple(p), d, (math.pi / 2, 0, 0), 0.05)
        cyl(r * 0.62, r * 2.3, tuple(p), w, (math.pi / 2, 0, 0), 0.03)
    cyl(0.2, 0.12, tuple(J[3]), d, bevel=0.02)
    for x in (-0.17, 0.17):
        box((0.06, 0.2, 0.42), (1.6 + x, 0.6, 1.3), d, bevel=0.015)
    box((0.3, 0.3, 0.3), (1.6, 0.6, 1.1), mat('#c9a878', 0.3, metal=1), bevel=0.03)
    box((1.6, 1.1, 0.8), (1.6, 0.6, 0.4), mat(pick('#cfd0d0', '#2a2d33'), 0.5), bevel=0.04)
    cam((-0.9, -6.6, 1.9), (0.3, 0.5, 1.5), 48, 5)


def lens():
    studio(plaster(pick('#dedbd6', '#151517')), 3.0, 360)
    b, rb = mat('#17181a', 0.35, metal=0.3), mat('#1c1d1f', 0.8, bump=0.0)
    M = Matrix.Translation((0.1, 0.4, 0.98)) @ Matrix.Rotation(0.5, 4, 'Z') @ Matrix.Rotation(math.pi / 2, 4, 'X')
    parts = [lathe([(0.0, -1.0), (0.78, -1.0), (0.8, -0.96), (0.8, -0.6), (0.92, -0.52), (0.95, 0.5), (0.98, 0.56), (0.98, 0.95), (0.95, 0.98), (0.9, 0.95), (0.86, 0.7), (0.8, 0.62), (0.78, 0.3), (0.0, 0.3)], (0, 0, 0), b, sub=1), lathe([(0, 0.52), (0.3, 0.6), (0.6, 0.6), (0.79, 0.52), (0.6, 0.42), (0, 0.38)], (0, 0, 0), glass('#dfe6ff')), lathe([(0, 0.34), (0.5, 0.31), (0.5, 0.3), (0, 0.3)], (0, 0, 0), mat('#28204a', 0.05, metal=0.8), sub=1), lathe([(0.955, 0.44), (0.965, 0.46), (0.955, 0.48)], (0, 0, 0), mat('#c8a45c', 0.25, metal=1.0), sub=1)]
    for i in range(60):
        a = i * math.pi / 30
        for z0, z1 in ((-0.4, 0.0), (0.12, 0.38)):
            q = box((0.055, 0.03, z1 - z0), (0, 0, 0), rb, bevel=0.008, seg=2)
            q.matrix_world = Matrix.Rotation(a, 4, 'Z') @ Matrix.Translation((0, 0.95, (z0 + z1) / 2))
            parts.append(q)
    bpy.context.view_layer.update()
    for o in parts:
        o.matrix_world = M @ o.matrix_world
    area((-1.5, -5, 2.5), (0, 0, 1), 1.2, 60, '#d9e4ff')
    cam((-1.9, -5.0, 1.5), (0.05, 0.2, 0.95), 55, 4)


def shelf():
    w = plaster(pick('#e8e0d4', '#2a2827'))
    box((20, 0.2, 14), (0, 1.0, 4), w, bevel=0)
    t = wood('#b68a5e', '#91663d')
    for z in (0.6, 2.1, 3.6):
        box((8, 0.9, 0.1), (0, 0.45, z), t, bevel=0.015)
    vase((-1.9, 0.45, 2.15), ceramic('#d5c5ae'), 0.72)
    vase((-1.2, 0.5, 2.15), ceramic('#6c5a4c'), 0.5)
    for i, c in enumerate(('#efe7da', '#c9b79d', '#7d8a7a')):
        lathe([(0, 0), (0.22, 0), (0.24, 0.03), (0.24, 0.32), (0.2, 0.36), (0, 0.36)], (0.0 + i * 0.6, 0.45, 2.15), ceramic(c), sub=1)
    for k in range(3):
        plate((1.95, 0.45, 2.16 + k * 0.07), 0.42, ceramic('#e9dfcf'))
    bottle((-1.7, 0.45, 0.65), glass('#d9c8a8', 0.05), t, 0.22, 0.75)
    bottle((-1.1, 0.45, 0.65), mat('#e9e2d6', 0.4), t, 0.2, 0.6)
    for i in range(5):
        box((0.19, 0.6, 0.85 + 0.08 * (i % 3)), (0.35 + i * 0.2, 0.5, 1.09 + 0.04 * (i % 3)), mat(('#8a6d55', '#e0d5c3', '#59645e', '#c5b193', '#3e4246')[i], 0.8), bevel=0.01)
    vase((2.1, 0.45, 0.65), ceramic('#b7c0b4'), 0.6)
    for s in range(3):
        branch((2.1, 0.45, 1.5), 1.2, t, leafm(), 10, 0.35, 31 + s)
    window_light(3.8 if not night else 1.5, aim=(0.3, 1, 2.2), loc=(-5.5, -5, 5.6), size=2.0)
    area((4, -4, 4), (0, 0.5, 2), 3, 170 if not night else 45, '#eef3ff')
    cam((-0.6, -5.8, 2.3), (0.1, 0.5, 2.0), 45, 5.6)


def circle():
    cove(plaster(pick('#e7e1d7', '#2a2a2e')), 5)
    n = 7
    for i in range(n):
        a = math.pi * 2 * i / n + 0.35
        chair((2.3 * math.cos(a), 1.2 + 2.0 * math.sin(a), 0), a - math.pi / 2, wood('#b3835a', '#8b5f3b') if i != 2 else mat('#3e4a52', 0.5))
    sun((0.85, 0.5, -0.8), 3.8 if not night else 1.4, 1.2, '#ffe9cb')
    if night:
        area((0, 1.2, 5), (0, 1.2, 0), 1.2, 260, '#ffd4a0')
    cam((-1.6, -6.8, 4.6), (0.05, 1.0, 0.65), 45, 7)


def pitch():
    g = mat(pick('#7c9a5e', '#27391f'), 0.95, bump=1.0, scale=160, second=pick('#5f8045', '#1b2a16'))
    box((60, 60, 0.2), (0, 0, -0.1), g, bevel=0)
    ln = mat('#f4f4ee', 0.9, bump=0.5, scale=90)
    box((0.22, 40, 0.012), (0.9, 0, 0.006), ln, (0, 0, -0.5), 0)
    b = ball(0.62, (-0.35, 0.1, 0.62), mat('#f3f1ea', 0.45, bump=0.05, scale=60))
    ico = bmesh.new()
    bmesh.ops.create_icosphere(ico, subdivisions=1, radius=0.62)
    dk = mat('#24272c', 0.5)
    for v in ico.verts:
        d = v.co.normalized()
        o = cyl(0.17, 0.03, tuple(Vector((-0.35, 0.1, 0.62)) + d * 0.607), dk, bevel=0.012, seg=5)
        o.rotation_euler = d.to_track_quat('Z', 'Y').to_euler()
    ico.free()
    sun((0.9, 0.7, -0.42), 4.4 if not night else 1.2, 0.8, '#ffe2b6')
    if night:
        area((-4, 4, 5), (0, 0, 0.4), 1.0, 700, '#eaf2ff')
    cam((-1.3, -5.0, 0.95), (0.1, 0.3, 0.62), 50, 2.8)


def beams():
    """Light falling into a tall quiet room."""
    m = plaster(pick('#e3d9c9', '#34302c'))
    box((12, 0.3, 14), (0, 5, 7), m, bevel=0)
    box((0.3, 24, 14), (-4, 0, 7), m, bevel=0)
    box((24, 24, 0.2), (0, 0, -0.1), mat(pick('#cbbca6', '#292521'), 0.35, bump=0.05, scale=8), bevel=0)
    for k in range(5):
        y = -4 + k * 2.2
        box((0.3, 1.5, 14), (4, y, 7), m, bevel=0)
    for k in range(5):
        box((1.6, 0.5, 0.5), (0.2, -0.6 + k * 1.15, 0.3), wood('#8d6646', '#6d4b30'), bevel=0.02).scale = (2.2, 1, 1)
    sun((-1.0, 0.18, -0.62), 6.5 if not night else 3.6, 0.8, '#ffdca8')
    area((0, -6, 8), (0, 2, 2), 5, 210 if not night else 30, '#e7efff')
    cam((0.4, -7.6, 1.8), (-0.3, 3, 2.7), 32, 8)


def bridge():
    box((80, 80, 0.1), (0, 0, -0.05), mat(pick('#c9d6dc', '#0e151b'), 0.05, coat=0.6), bevel=0)
    m = paper(pick('#f3f1ec', '#b7bac0'))
    box((26, 1.4, 0.16), (0, 0, 1.6), m, bevel=0.02)
    for px in (-3.2, 3.6):
        for y in (-0.62, 0.62):
            box((0.24, 0.16, 6.2), (px, y, 3.1), m, bevel=0.02)
        box((0.24, 1.4, 0.2), (px, 0, 5.6), m, bevel=0.02)
        for y in (-0.62, 0.62):
            for k in range(1, 10):
                for s in (-1, 1):
                    tube([(px, y, 6.05 - k * 0.12), (px + s * k * 0.36, y, 1.68)], 0.012, dark_steel() if not night else steel(), smooth=False)
    sun((0.7, 0.8, -0.5), 3.8 if not night else 1.0, 0.8, '#ffe4c0' if not night else '#b9ccff')
    if night:
        for k in range(14):
            ball(0.04, (-6 + k * 0.95, -0.66, 1.85), mat('#ffc27a', 0.5, emit=40))
    area((0, 20, 8), (0, 0, 2), 16, 2600 if not night else 420, '#fff1df' if not night else '#52699a')
    cam((-6.4, -7.4, 1.5), (0.0, 0, 2.6), 34, 8)


def solar():
    box((60, 60, 0.2), (0, 0, -0.1), plaster(pick('#d9d5cc', '#1a1c20')), bevel=0)
    cell = mat('#16233c', 0.12, metal=0.3, coat=1.0)
    fr = steel('#d5d8db', 0.3)
    for j in range(4):
        for i in range(-3, 4):
            e = bpy.data.objects.new('e', None)
            bpy.context.collection.objects.link(e)
            e.location, e.rotation_euler = (i * 2.05, j * 2.7 - 1.2, 0.85), (0.5, 0, 0)
            for o in [box((1.98, 1.5, 0.05), (0, 0, 0), fr, bevel=0.01)] + [box((0.29, 0.33, 0.01), (-0.78 + a * 0.312, -0.53 + b * 0.355, 0.03), cell, bevel=0.0) for a in range(6) for b in range(4)]:
                o.parent = e
    sun((0.5, 0.75, -0.55), 4.0 if not night else 1.3, 0.8, '#ffe3bb')
    area((-3, 14, 7), (0, 0, 0.6), 10, 2200 if not night else 700, '#ffe9d0' if not night else '#ff9f68')
    cam((-3.6, -5.4, 2.3), (0.3, 0.5, 0.75), 42, 6)


def easel():
    """Brushes, paint and a roller: a painter's bench."""
    cove(plaster(pick('#e9e4db', '#26272a')), 2.4)
    box((9, 3, 0.2), (0, 0.6, 0.1), wood('#bb9068', '#976b44'), bevel=0.02)
    for x, y, c, s in ((-0.9, 0.6, '#e9e2d4', 1.0), (0.1, 0.9, '#a8b3a6', 1.0), (0.95, 0.5, '#c48f74', 0.8)):
        lathe([(0, 0), (0.42 * s, 0), (0.42 * s, 0.8 * s), (0.44 * s, 0.82 * s), (0.4 * s, 0.83 * s), (0.39 * s, 0.7 * s), (0, 0.7 * s)], (x, y, 0.2), steel('#cfd1d3', 0.35), sub=0)
        cyl(0.385 * s, 0.02, (x, y, 0.2 + 0.72 * s), mat(c, 0.15, coat=0.8), bevel=0)
    for k, (x, y, a) in enumerate(((1.9, 0.4, 0.9), (2.2, 0.0, 1.1))):
        M = Matrix.Translation((x, y - 0.3, 0.27)) @ Matrix.Rotation(a, 4, 'Z')
        parts = [box((1.0, 0.13, 0.08), (-0.75, 0, 0), wood('#c79a66', '#a87743'), bevel=0.035), box((0.28, 0.42, 0.1), (-0.12, 0, 0), steel('#c9a878', 0.3), bevel=0.01), box((0.55, 0.42, 0.085), (0.28, 0, 0), mat('#3b2c22', 0.9, bump=1, scale=40, stretch=(1, 30, 30)), bevel=0.02)]
        bpy.context.view_layer.update()
        for o in parts:
            o.matrix_world = M @ o.matrix_world
    window_light(3.6 if not night else 1.6, aim=(0.4, 2.4, 1.5), size=1.7)
    area((3.5, -4, 4), (0, 0.4, 0.5), 3, 170 if not night else 45, '#eaf1ff')
    cam((-0.7, -4.7, 3.3), (0.45, 0.5, 0.55), 50, 5)


def bowl():
    """A pet's corner: a bowl, a ball, a blanket."""
    cove(plaster(pick('#e9e2d6', '#2a2826')), 2.6, 0.02)
    box((20, 12, 0.1), (0, -1, -0.04), wood('#c29b70', '#a0764b'), bevel=0)
    lathe([(0, 0.05), (0.62, 0.05), (0.72, 0), (0.78, 0.02), (0.68, 0.42), (0.64, 0.44), (0.6, 0.4), (0.52, 0.16), (0, 0.14)], (-0.6, 0.2, 0.01), ceramic('#e9ddca'))
    r = random.Random(2)
    for i in range(60):
        a, d = r.uniform(0, 6.28), 0.48 * math.sqrt(r.random())
        ball(0.075, (-0.6 + d * math.cos(a), 0.2 + d * math.sin(a), 0.26 + r.uniform(0, .09)), mat('#8c5b36', 0.8), (1, 1, 0.7))
    ball(0.36, (0.75, -0.25, 0.37), mat(pick('#c3604a', '#a84d3a'), 0.85, bump=0.5, scale=90, sheen=0.5))
    box((2.4, 1.5, 0.34), (1.0, 1.5, 0.18), linen('#cdbfa9'), (0, 0, -0.1), 0.17, 8)
    box((1.9, 1.05, 0.2), (1.0, 1.48, 0.38), linen('#efe7da'), (0, 0, -0.1), 0.1, 8)
    window_light(3.8 if not night else 1.6, aim=(0.4, 2.6, 1.2), size=1.7)
    area((3.5, -4, 4), (0, 0.4, 0.5), 3, 150 if not night else 40, '#eaf1ff')
    cam((-1.0, -4.9, 1.9), (0.3, 0.5, 0.45), 48, 4.5)


SCENES = [folds, ribbons, layers, arches, facade, stairs, room, door, stones, timber, furniture, copper, gears, cables, lamps, house, city, roof, swatches, plant, leaves, books, desk, columns, spheres, water, bottles, towels, weights, mat_roll, strands, coffee, table, glasses, bread, bed, laptop, phone, servers, parcels, robot, lens, shelf, circle, pitch, beams, bridge, solar, easel, bowl]

LIFT = {'beams': 2.2, 'solar': 2.4, 'facade': 1.9, 'ribbons': 1.7, 'furniture': 1.6, 'room': 1.5, 'easel': 1.6, 'weights': 1.3, 'mat-roll': 1.3, 'lamps': 1.3,
        'leaves': 1.1, 'lens': 1.1, 'columns': 0.9, 'bottles': 0.9, 'bowl': 0.9, 'stairs': 0.7, 'copper': 0.6, 'shelf': 0.5, 'roof': 0.4, 'door': 0.5, 'arches': 0.6}

only = OPT.get('only', '').split(',') if OPT.get('only') else None
os.makedirs(OUT, exist_ok=True)
for scene in SCENES:
    name = scene.__name__.replace('_', '-')
    if only and name not in only:
        continue
    for mode in (('day', 'night') if MODE == 'both' else (MODE,)):
        night = mode == 'night'
        try:
            reset()
            scene()
            if night:
                # Scenes lit by a window alone sink into black; they are developed longer.
                bpy.context.scene.view_settings.exposure += LIFT.get(name, 0)
            bpy.context.scene.render.filepath = os.path.join(OUT, f'{name}-{mode}.webp')
            bpy.ops.render.render(write_still=True)
            print(f'DONE {name}-{mode}', flush=True)
        except Exception as e:
            import traceback
            traceback.print_exc()
            print(f'FAILED {name}-{mode}: {e}', flush=True)
