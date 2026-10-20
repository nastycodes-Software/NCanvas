/**
 * The chart kit of the analytics screens: SVG, themed by the product's
 * tokens, no library. Every chart takes plain rows, renders responsively
 * inside its container and explains itself on hover.
 *
 *  - `TimeSeriesChart`  lines over days, with an optional previous period
 *  - `BarList`          a ranked breakdown: label, bar, value
 *  - `FunnelSteps`      the drop from step to step
 *  - `Sparkline`        a tiny trend beside a number
 *  - `DonutChart`       a share of the whole
 *  - `Distribution`     a row of proportional segments (hours, depth)
 */
import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { cn } from '@/lib/utils';

export const CHART_COLORS = ['var(--color-accent)', 'var(--color-accent-secondary)', 'var(--color-success)', 'var(--color-warning)', 'var(--color-info)', 'var(--color-danger)'];

function useWidth<T extends HTMLElement>(): [React.RefObject<T>, number] {
  const ref = useRef<T>(null);
  const [width, setWidth] = useState(0);
  useEffect(() => {
    const element = ref.current;
    if (!element) return;
    const update = () => setWidth(element.getBoundingClientRect().width);
    update();
    const observer = new ResizeObserver(update);
    observer.observe(element);
    return () => observer.disconnect();
  }, []);
  return [ref, width];
}

function niceMax(value: number): number {
  if (value <= 0) return 1;
  const magnitude = 10 ** Math.floor(Math.log10(value));
  const normalized = value / magnitude;
  const step = normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 2.5 ? 2.5 : normalized <= 5 ? 5 : 10;
  return step * magnitude;
}

function shortNumber(value: number): string {
  if (Math.abs(value) >= 1_000_000) return `${(value / 1_000_000).toFixed(1).replace(/\.0$/, '')}M`;
  if (Math.abs(value) >= 1_000) return `${(value / 1_000).toFixed(1).replace(/\.0$/, '')}k`;
  return Number.isInteger(value) ? String(value) : value.toFixed(1);
}

function dayLabel(day: string, locale?: string): string {
  const date = new Date(`${day}T00:00:00Z`);
  if (Number.isNaN(date.getTime())) return day;
  return new Intl.DateTimeFormat(locale ?? navigator.language, { day: 'numeric', month: 'short', timeZone: 'UTC' }).format(date);
}

export interface SeriesMetric {
  key: string;
  label: string;
  color?: string;
  /** How a value of this metric is written in the tooltip and on the axis. */
  format?: (value: number) => string;
  /** Draw on a second axis, scaled to its own maximum (revenue beside sessions). */
  axis?: 'left' | 'right';
}

export function TimeSeriesChart({
  rows,
  previous,
  metrics,
  height = 220,
  className,
  emptyLabel,
  locale,
}: {
  rows: Array<Record<string, number | string>>;
  /** The period before: same length, drawn dashed and muted. */
  previous?: Array<Record<string, number | string>> | null;
  metrics: SeriesMetric[];
  height?: number;
  className?: string;
  emptyLabel: string;
  locale?: string;
}) {
  const [ref, width] = useWidth<HTMLDivElement>();
  const [hover, setHover] = useState<number | null>(null);
  const padding = { top: 12, right: 12, bottom: 24, left: 40 };
  const innerWidth = Math.max(0, width - padding.left - padding.right);
  const innerHeight = height - padding.top - padding.bottom;

  const scales = useMemo(() => {
    const result: Record<string, number> = {};
    for (const axis of ['left', 'right'] as const) {
      let max = 0;
      for (const metric of metrics) {
        if ((metric.axis ?? 'left') !== axis) continue;
        for (const row of rows) max = Math.max(max, Number(row[metric.key] ?? 0));
        for (const row of previous ?? []) max = Math.max(max, Number(row[metric.key] ?? 0));
      }
      result[axis] = niceMax(max);
    }
    return result;
  }, [rows, previous, metrics]);

  const total = rows.reduce((sum, row) => sum + metrics.reduce((inner, metric) => inner + Number(row[metric.key] ?? 0), 0), 0);
  const x = (index: number) => padding.left + (rows.length <= 1 ? innerWidth / 2 : (index / (rows.length - 1)) * innerWidth);
  const y = (value: number, axis: 'left' | 'right') => padding.top + innerHeight - (value / (scales[axis] || 1)) * innerHeight;
  const path = (source: Array<Record<string, number | string>>, metric: SeriesMetric) =>
    source.map((row, index) => `${index === 0 ? 'M' : 'L'}${x(index).toFixed(1)},${y(Number(row[metric.key] ?? 0), metric.axis ?? 'left').toFixed(1)}`).join(' ');
  const ticks = [0, 0.25, 0.5, 0.75, 1];
  const labelEvery = rows.length <= 8 ? 1 : Math.ceil(rows.length / 6);

  return (
    <div ref={ref} className={cn('relative w-full', className)} style={{ height }}>
      {width > 0 && (
        <svg width={width} height={height} className="block" role="img">
          {ticks.map((tick) => (
            <g key={tick}>
              <line x1={padding.left} x2={width - padding.right} y1={padding.top + innerHeight - tick * innerHeight} y2={padding.top + innerHeight - tick * innerHeight} stroke="var(--color-border-subtle)" strokeDasharray={tick === 0 ? undefined : '2 3'} />
              <text x={padding.left - 6} y={padding.top + innerHeight - tick * innerHeight + 3} textAnchor="end" fontSize={10} fill="var(--color-fg-subtle)">{shortNumber(tick * (scales.left || 0))}</text>
            </g>
          ))}
          {rows.map((row, index) => (index % labelEvery === 0 || index === rows.length - 1) && (
            <text key={String(row.day ?? index)} x={x(index)} y={height - 6} textAnchor={index === 0 ? 'start' : index === rows.length - 1 ? 'end' : 'middle'} fontSize={10} fill="var(--color-fg-subtle)">
              {dayLabel(String(row.day ?? ''), locale)}
            </text>
          ))}
          {previous && previous.length === rows.length && metrics.map((metric) => (
            <path key={`prev-${metric.key}`} d={path(previous, metric)} fill="none" stroke={metric.color ?? CHART_COLORS[0]} strokeWidth={1} strokeDasharray="3 3" opacity={0.45} />
          ))}
          {metrics.map((metric, position) => {
            const color = metric.color ?? CHART_COLORS[position % CHART_COLORS.length];
            const area = rows.length > 1 && position === 0
              ? `${path(rows, metric)} L${x(rows.length - 1).toFixed(1)},${(padding.top + innerHeight).toFixed(1)} L${x(0).toFixed(1)},${(padding.top + innerHeight).toFixed(1)} Z`
              : null;
            return (
              <g key={metric.key}>
                {area && <path d={area} fill={color} opacity={0.08} />}
                <path d={path(rows, metric)} fill="none" stroke={color} strokeWidth={1.75} strokeLinejoin="round" strokeLinecap="round" />
                {rows.length === 1 && <circle cx={x(0)} cy={y(Number(rows[0][metric.key] ?? 0), metric.axis ?? 'left')} r={3} fill={color} />}
              </g>
            );
          })}
          {hover !== null && rows[hover] && (
            <g>
              <line x1={x(hover)} x2={x(hover)} y1={padding.top} y2={padding.top + innerHeight} stroke="var(--color-border-strong)" />
              {metrics.map((metric, position) => (
                <circle key={metric.key} cx={x(hover)} cy={y(Number(rows[hover][metric.key] ?? 0), metric.axis ?? 'left')} r={3.5} fill="var(--color-bg)" stroke={metric.color ?? CHART_COLORS[position % CHART_COLORS.length]} strokeWidth={2} />
              ))}
            </g>
          )}
          <rect
            x={padding.left}
            y={padding.top}
            width={innerWidth}
            height={innerHeight}
            fill="transparent"
            onMouseMove={(event) => {
              const bounds = (event.currentTarget as SVGRectElement).getBoundingClientRect();
              const ratio = innerWidth > 0 ? (event.clientX - bounds.left) / innerWidth : 0;
              setHover(Math.max(0, Math.min(rows.length - 1, Math.round(ratio * (rows.length - 1)))));
            }}
            onMouseLeave={() => setHover(null)}
          />
        </svg>
      )}
      {hover !== null && rows[hover] && width > 0 && (
        <div
          className="pointer-events-none absolute top-2 z-10 rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] px-2.5 py-1.5 text-xs shadow-md"
          style={{ left: Math.min(Math.max(x(hover) - 60, 0), Math.max(0, width - 150)) }}
        >
          <div className="mb-1 font-medium text-[var(--color-fg)]">{dayLabel(String(rows[hover].day ?? ''), locale)}</div>
          {metrics.map((metric, position) => {
            const value = Number(rows[hover][metric.key] ?? 0);
            const before = previous && previous[hover] ? Number(previous[hover][metric.key] ?? 0) : null;
            return (
              <div key={metric.key} className="flex items-center justify-between gap-3 text-[var(--color-fg-muted)]">
                <span className="flex items-center gap-1.5"><span className="inline-block h-2 w-2 rounded-full" style={{ background: metric.color ?? CHART_COLORS[position % CHART_COLORS.length] }} />{metric.label}</span>
                <span className="tabular-nums text-[var(--color-fg)]">{metric.format ? metric.format(value) : shortNumber(value)}{before !== null && <span className="ml-1 text-[var(--color-fg-subtle)]">({metric.format ? metric.format(before) : shortNumber(before)})</span>}</span>
              </div>
            );
          })}
        </div>
      )}
      {total === 0 && (
        <div className="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-[var(--color-fg-subtle)]">{emptyLabel}</div>
      )}
    </div>
  );
}

export function BarList<T>({
  rows,
  value,
  label,
  secondary,
  format = shortNumber,
  max,
  onSelect,
  emptyLabel,
  color = CHART_COLORS[0],
  className,
  limit,
}: {
  rows: T[];
  value: (row: T) => number;
  label: (row: T) => ReactNode;
  secondary?: (row: T) => ReactNode;
  format?: (value: number, row: T) => string;
  max?: number;
  onSelect?: (row: T) => void;
  emptyLabel: string;
  color?: string;
  className?: string;
  limit?: number;
}) {
  const visible = limit ? rows.slice(0, limit) : rows;
  const top = max ?? Math.max(1, ...visible.map(value));
  if (visible.length === 0) {
    return <div className={cn('py-6 text-center text-xs text-[var(--color-fg-subtle)]', className)}>{emptyLabel}</div>;
  }
  return (
    <ul className={cn('flex flex-col gap-1', className)}>
      {visible.map((row, index) => {
        const amount = value(row);
        const body = (
          <>
            <div className="absolute inset-y-0 left-0 rounded-sm" style={{ width: `${Math.max(1, (amount / top) * 100)}%`, background: color, opacity: 0.14 }} />
            <div className="relative flex min-w-0 items-center justify-between gap-3 px-2 py-1 text-sm">
              <span className="flex min-w-0 items-center gap-2 truncate text-[var(--color-fg)]">
                <span className="truncate">{label(row)}</span>
                {secondary && <span className="hidden truncate text-xs text-[var(--color-fg-subtle)] sm:inline">{secondary(row)}</span>}
              </span>
              <span className="shrink-0 tabular-nums text-[var(--color-fg-muted)]">{format(amount, row)}</span>
            </div>
          </>
        );
        return (
          <li key={index} className="relative">
            {onSelect ? (
              <button type="button" onClick={() => onSelect(row)} className="relative block w-full rounded-sm text-left transition-colors hover:bg-[var(--color-bg-subtle)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]">{body}</button>
            ) : (
              <div className="relative">{body}</div>
            )}
          </li>
        );
      })}
    </ul>
  );
}

export function FunnelSteps({
  steps,
  format = shortNumber,
  rateLabel,
  dropLabel,
  className,
}: {
  steps: Array<{ name: string; sessions: number; rate_from_previous: number; rate_from_start: number; drop_off: number }>;
  format?: (value: number) => string;
  rateLabel: (rate: number) => string;
  dropLabel: (count: number) => string;
  className?: string;
}) {
  const top = Math.max(1, steps[0]?.sessions ?? 0);
  return (
    <ol className={cn('flex flex-col gap-3', className)}>
      {steps.map((step, index) => (
        <li key={index} className="grid grid-cols-[1.5rem_1fr_auto] items-center gap-3">
          <span className="mono-label text-[var(--color-fg-subtle)]">{index + 1}</span>
          <div className="min-w-0">
            <div className="flex items-center justify-between gap-3 text-sm">
              <span className="truncate text-[var(--color-fg)]">{step.name}</span>
              <span className="tabular-nums text-[var(--color-fg-muted)]">{format(step.sessions)}</span>
            </div>
            <div className="mt-1 h-2 w-full overflow-hidden rounded-sm bg-[var(--color-bg-muted)]">
              <div className="h-full rounded-sm bg-[var(--color-accent)]" style={{ width: `${Math.max(step.sessions > 0 ? 1 : 0, (step.sessions / top) * 100)}%` }} />
            </div>
          </div>
          <div className="w-28 text-right text-xs text-[var(--color-fg-subtle)]">
            {index === 0 ? rateLabel(1) : (
              <>
                <div className="text-[var(--color-fg-muted)]">{rateLabel(step.rate_from_previous)}</div>
                <div>{dropLabel(step.drop_off)}</div>
              </>
            )}
          </div>
        </li>
      ))}
    </ol>
  );
}

export function Sparkline({ values, color = CHART_COLORS[0], width = 96, height = 28, className }: { values: number[]; color?: string; width?: number; height?: number; className?: string }) {
  if (values.length === 0) return null;
  const max = Math.max(1, ...values);
  const step = values.length > 1 ? width / (values.length - 1) : width;
  const d = values.map((value, index) => `${index === 0 ? 'M' : 'L'}${(index * step).toFixed(1)},${(height - 2 - (value / max) * (height - 4)).toFixed(1)}`).join(' ');
  return (
    <svg width={width} height={height} className={cn('block', className)} aria-hidden="true">
      <path d={d} fill="none" stroke={color} strokeWidth={1.5} strokeLinejoin="round" strokeLinecap="round" />
    </svg>
  );
}

export function DonutChart({
  slices,
  size = 128,
  thickness = 16,
  format = shortNumber,
  className,
  emptyLabel,
}: {
  slices: Array<{ label: string; value: number; color?: string }>;
  size?: number;
  thickness?: number;
  format?: (value: number) => string;
  className?: string;
  emptyLabel: string;
}) {
  const total = slices.reduce((sum, slice) => sum + slice.value, 0);
  const radius = (size - thickness) / 2;
  const circumference = 2 * Math.PI * radius;
  let offset = 0;
  return (
    <div className={cn('flex items-center gap-4', className)}>
      <svg width={size} height={size} className="shrink-0" role="img">
        <circle cx={size / 2} cy={size / 2} r={radius} fill="none" stroke="var(--color-bg-muted)" strokeWidth={thickness} />
        {total > 0 && slices.map((slice, index) => {
          const length = (slice.value / total) * circumference;
          const element = (
            <circle
              key={index}
              cx={size / 2}
              cy={size / 2}
              r={radius}
              fill="none"
              stroke={slice.color ?? CHART_COLORS[index % CHART_COLORS.length]}
              strokeWidth={thickness}
              strokeDasharray={`${length} ${circumference - length}`}
              strokeDashoffset={-offset}
              transform={`rotate(-90 ${size / 2} ${size / 2})`}
            />
          );
          offset += length;
          return element;
        })}
        <text x={size / 2} y={size / 2 + 4} textAnchor="middle" fontSize={14} fontWeight={600} fill="var(--color-fg)">{total > 0 ? format(total) : ''}</text>
      </svg>
      <ul className="flex min-w-0 flex-col gap-1 text-sm">
        {total === 0 && <li className="text-xs text-[var(--color-fg-subtle)]">{emptyLabel}</li>}
        {total > 0 && slices.map((slice, index) => (
          <li key={index} className="flex items-center justify-between gap-3">
            <span className="flex min-w-0 items-center gap-2 text-[var(--color-fg)]"><span className="inline-block h-2 w-2 shrink-0 rounded-full" style={{ background: slice.color ?? CHART_COLORS[index % CHART_COLORS.length] }} /><span className="truncate">{slice.label}</span></span>
            <span className="tabular-nums text-[var(--color-fg-muted)]">{Math.round((slice.value / total) * 100)} %</span>
          </li>
        ))}
      </ul>
    </div>
  );
}

/** Proportional columns for an ordered scale: hours of the day, scroll depth. */
export function Distribution({
  buckets,
  format = shortNumber,
  height = 96,
  color = CHART_COLORS[0],
  className,
}: {
  buckets: Array<{ label: string; value: number; hint?: string }>;
  format?: (value: number) => string;
  height?: number;
  color?: string;
  className?: string;
}) {
  const max = Math.max(1, ...buckets.map((bucket) => bucket.value));
  return (
    <div className={cn('flex w-full items-end gap-1', className)} style={{ height }}>
      {buckets.map((bucket, index) => (
        <div key={index} className="group relative flex h-full flex-1 flex-col justify-end" title={`${bucket.hint ?? bucket.label}: ${format(bucket.value)}`}>
          <div className="w-full rounded-t-sm transition-opacity group-hover:opacity-80" style={{ height: `${Math.max(bucket.value > 0 ? 2 : 0, (bucket.value / max) * 100)}%`, background: color, opacity: 0.7 }} />
          <div className="mt-1 truncate text-center text-[10px] text-[var(--color-fg-subtle)]">{bucket.label}</div>
        </div>
      ))}
    </div>
  );
}

/** A number with its change against the previous period. */
export function Delta({ value, invert = false, format }: { value: number | null; invert?: boolean; format?: (value: number) => string }) {
  if (value === null || !Number.isFinite(value)) return <span className="text-xs text-[var(--color-fg-subtle)]">—</span>;
  const good = invert ? value < 0 : value > 0;
  const tone = value === 0 ? 'text-[var(--color-fg-subtle)]' : good ? 'text-[var(--color-success)]' : 'text-[var(--color-danger)]';
  const text = format ? format(value) : `${value > 0 ? '+' : ''}${(value * 100).toFixed(1)} %`;
  return <span className={cn('text-xs tabular-nums', tone)}>{text}</span>;
}
