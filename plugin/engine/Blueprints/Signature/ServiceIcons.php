<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Kit\Icons;

/** The drawn sign for a service, chosen by what its title talks about. */
final class ServiceIcons
{
    private const SIGNS = [
        'car' => '/stadtfahrt|großraum|wagen|fahrzeug|autos?$|around town|taxis|cars|vehicle/iu',
        'plane' => '/flughafen|airport/iu',
        'heart' => '/krankenfahrt|medical journ|chronisch|long-term/iu',
        'send' => '/kurier|courier/iu',
        'briefcase' => '/firmenkund|business cust/iu',
        'utensils' => '/fleisch|wurst|schinken|theke|meat|sausage|counter|party ?service|catering/iu',
        'cog' => '/reifen|inspektion|zubehör|tyre|servicing|accessor/iu',
        'flower' => '/strauß|sträuße|floristik|blumen|bouquet|flower/iu',
        'sprout' => '/mehl|müsli|backzutat|flour|muesli/iu',
        'key' => '/neuvermiet|finanzierung und leasing|finance and leasing/iu',
        'bolt' => '/elektro|strom|electr|power|wallbox|lade/iu',
        'sun' => '/photovolt|solar|terrass|terrace|licht|beleucht|light/iu',
        'flame' => '/heiz|wärme|heat|grill/iu',
        'droplet' => '/wasser|sanitär|bad|water|plumb|bewässer|abwasser|bäder|bath/iu',
        'wind' => '/lüft|klima|ventil|air/iu',
        'server' => '/server|netzwerk|datennetz|network|hosting|betrieb$/iu',
        'cloud' => '/cloud|microsoft/iu',
        'database' => '/daten|data|belege/iu',
        'lock' => '/sicher|security|rechte und|datenschutz|absicher/iu',
        'smartphone' => '/app$|apps|ios|mobil|phone/iu',
        'code' => '/entwicklung|develop|web|programm/iu',
        'puzzle' => '/schnittstell|anbind|integrat|interface/iu',
        'refresh' => '/wart|reparat|modernis|repair|mainten|instandh|pflege und rep/iu',
        'chart' => '/auswert|kennzahl|report|analy|figures|abschluss/iu',
        'receipt' => '/abrechn|buch|rechnung|steuer|tax|lohn|payroll|invoice/iu',
        'savings' => '/spar|vermög|vorsorge|altersv|saving|förder|zustift/iu',
        'scale' => '/recht|law|gutacht/iu',
        'handshake' => '/beratung|zusammenarb|moderat|consult|verkauf|handel|advice|mitglied/iu',
        'target' => '/strateg|ziel|kampagn|goal/iu',
        'compass' => '/konzept|orientier|planung|concept|plan$|planning/iu',
        'ruler' => '/maß|absteck|vermess|zuschnitt|measure|konstrukt/iu',
        'home' => '/haus|wohn|home|immobil|house|miet/iu',
        'building' => '/gewerbe|büro|unternehmen|bauten|fassad|firmen|office|commerc/iu',
        'hardhat' => '/bau|roh|construct|sanier|umbau/iu',
        'box' => '/möbel|verpack|sortiment|lager|kollektion|furnitur|packag/iu',
        'truck' => '/transport|versand|liefer|logist|shipping|deliver/iu',
        'trees' => '/garten|baum|grün|pflanz|garden|tree|umgebung|freiräum/iu',
        'brush' => '/farb|mal|anstrich|lack|tapet|paint|colour|gestalt|design|balayage/iu',
        'palette' => '/material|marke|erscheinung|brand|kunst/iu',
        'scissors' => '/schnitt|haar|bart|hair|cut/iu',
        'smile' => '/kinder|zahn|lächel|child|kids|dental/iu',
        'hand-heart' => '/betreu|therap|pflege|care|massag|hilfe|trauer|ehrenamt/iu',
        'activity' => '/gymnast|sport|beweg|ausdauer|train|kurs/iu',
        'dumbbell' => '/kraft|strength|personal/iu',
        'stethoscope' => '/sprech|unters|medizin|labor|impf|consultation/iu',
        'users' => '/team|gruppe|familie|gemeinschaft|personal|mannschaft|treffen|jugend|people/iu',
        'education' => '/schul|unterricht|seminar|lehr|lern|bildung|teach|course/iu',
        'calendar' => '/termin|veranstalt|feier|event|hochzeit|vorbestell|anmeld|tagung/iu',
        'tag' => '/gutschein|geschenk|preis|gift/iu',
        'utensils' => '/küch|essen|karte|mittag|abend|buffet|food|kitchen|dinner|lunch|vegetar|snack/iu',
        'wine' => '/wein|drink|bar|getränk|wine|alkohol|klassiker/iu',
        'coffee' => '/kaffee|frühstück|coffee|breakfast|kuchen|gebäck|bohne/iu',
        'bed' => '/zimmer|übernacht|room|schlaf/iu',
        'camera' => '/foto|porträt|bild|photo|präsent/iu',
        'search' => '/such|analyse|prüf|search|inspection|bewert/iu',
        'document' => '/ausweis|dokument|vertrag|antrag|text|editorial|beglaub|testament|document|lageplan/iu',
        'cog' => '/masch|automat|steuer|robot|machin|prozess|ablä/iu',
        'eye' => '/sichtbar|überwach|kontrolle/iu',
        'music' => '/musik|music/iu',
        'leaf' => '/natur|energie|energy|vegan|yoga|medit/iu',
        'hammer' => '/treppe|tür|innenausbau|montage|beton|restaur|handwerk|carpent|dach/iu',
    ];

    private const OTHERS = ['layers', 'compass', 'star', 'target', 'shield', 'workflow', 'gem', 'box', 'flag'];

    public static function for(string $title, int $position = 0): string
    {
        foreach (self::SIGNS as $icon => $pattern) {
            if (preg_match($pattern, $title) === 1 && Icons::has($icon)) {
                return $icon;
            }
        }
        $icon = self::OTHERS[$position % count(self::OTHERS)];

        return Icons::has($icon) ? $icon : 'layers';
    }
}
