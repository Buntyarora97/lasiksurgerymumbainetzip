<?php
declare(strict_types=1);

header('Content-Type: image/svg+xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400, stale-while-revalidate=604800');

$slug = strtolower(trim((string)($_GET['slug'] ?? '')));
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    http_response_code(404);
    exit;
}

$title = trim((string)($_GET['title'] ?? 'LASIK Patient Guide'));
$title = strip_tags($title);
$title = preg_replace('/[\r\n\t]+/u', ' ', $title) ?? 'LASIK Patient Guide';
$title = preg_replace('/\s+/u', ' ', $title) ?? 'LASIK Patient Guide';
preg_match_all('/./us', $title, $titleCharacters);
$title = implode('', array_slice($titleCharacters[0] ?? [], 0, 180));

function blogCoverLines(string $text, int $limit = 22, int $maxLines = 4): array
{
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        preg_match_all('/./us', $candidate, $chars);
        if ($line !== '' && count($chars[0]) > $limit) {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $candidate;
        }
    }
    if ($line !== '') $lines[] = $line;
    if (count($lines) > $maxLines) {
        $lines = array_slice($lines, 0, $maxLines);
        $last = rtrim($lines[$maxLines - 1], " .,:;!?-") . '…';
        $lines[$maxLines - 1] = $last;
    }
    return $lines ?: ['LASIK Patient Guide'];
}

$scene = 'eye';
$sceneLabel = 'EYE HEALTH & VISION';
if (preg_match('/(cost|price|emi|insurance|payment|quote|offer|range)/', $slug)) {
    $scene = 'finance'; $sceneLabel = 'COST & COVERAGE';
} elseif (preg_match('/(athlet|cricket|exercise|swimming|defence|police|sport)/', $slug)) {
    $scene = 'sport'; $sceneLabel = 'ACTIVE LIFE';
} elseif (preg_match('/(actors|models|on-camera)/', $slug)) {
    $scene = 'camera'; $sceneLabel = 'ON-CAMERA LIFE';
} elseif (preg_match('/(digital|screen|it-professional|back-to-work)/', $slug)) {
    $scene = 'digital'; $sceneLabel = 'WORK & SCREENS';
} elseif (preg_match('/(flying|fly-after|driving|drive-after|monsoon|makeup)/', $slug)) {
    $scene = 'travel'; $sceneLabel = 'DAILY ROUTINES';
} elseif (preg_match('/(after-40|after-45|right-age|age-limit|students|exam|surgery-day|how-long-does-lasik-take)/', $slug)) {
    $scene = 'calendar'; $sceneLabel = 'TIMING & PLANNING';
} elseif (preg_match('/(recovery|long-term|blurry|halos|glare|dry-eyes|sleeping|power-come-back|red-spot)/', $slug)) {
    $scene = 'recovery'; $sceneLabel = 'RECOVERY & SYMPTOMS';
} elseif (preg_match('/(high-cylinder|cylindrical|pachymetry|topography|power-stability)/', $slug)) {
    $scene = 'eye'; $sceneLabel = 'CORNEA & MEASUREMENTS';
} elseif (preg_match('/(chashma|glasses|reading|myopia|cylindrical|high-cylinder)/', $slug)) {
    $scene = 'glasses'; $sceneLabel = 'GLASSES & PRESCRIPTION';
} elseif (preg_match('/(vs-|versus|comparison|decision-guide|compare|bladeless|silk-vs|smile-vs)/', $slug)) {
    $scene = 'compare'; $sceneLabel = 'COMPARE YOUR OPTIONS';
} elseif (preg_match('/(safe|blindness|risk|ectasia|retina|diabetes|pregnancy|keratoconus|painful|myth|lazy-eye|thin-cornea)/', $slug)) {
    $scene = 'safety'; $sceneLabel = 'SAFETY & SCREENING';
} elseif (preg_match('/(consultation|surgeon|candidate|eligibility|tests|topography|pachymetry|power-stability|contact-lenses|same-day|both-eyes)/', $slug)) {
    $scene = 'consult'; $sceneLabel = 'EVALUATION & TESTS';
}

$scenes = [
    'eye' => '<path d="M-178 0Q0-142 178 0Q0 142-178 0Z" fill="#fff" stroke="{ink}" stroke-width="12"/><circle r="82" fill="{soft}"/><circle r="58" fill="{accent}"/><circle r="27" fill="{ink}"/><circle cx="17" cy="-19" r="11" fill="#fff"/><circle r="116" fill="none" stroke="{ink}" stroke-width="5" stroke-dasharray="10 12" opacity=".42"/>',
    'consult' => '<circle cx="-73" cy="-93" r="42" fill="{soft}"/><circle cx="82" cy="-78" r="40" fill="{accent}"/><path d="M-149 81Q-142-19-72-21Q-4-19 7 81M14 80Q20-5 81-7Q144-5 151 80" fill="none" stroke="{ink}" stroke-width="22" stroke-linecap="round"/><path d="M-180 104H180M-104 105V145M107 105V145" fill="none" stroke="{gold}" stroke-width="12" stroke-linecap="round"/><circle cx="-83" cy="-92" r="7" fill="{ink}"/><circle cx="70" cy="-79" r="7" fill="{ink}"/>',
    'glasses' => '<rect x="-172" y="-78" width="142" height="112" rx="36" fill="none" stroke="{ink}" stroke-width="16"/><rect x="30" y="-78" width="142" height="112" rx="36" fill="none" stroke="{ink}" stroke-width="16"/><path d="M-30-42Q0-62 30-42M-172-44L-208-61M172-44L208-61" fill="none" stroke="{accent}" stroke-width="15" stroke-linecap="round"/><circle cx="-100" cy="-20" r="24" fill="{soft}" opacity=".75"/><circle cx="101" cy="-20" r="24" fill="{soft}" opacity=".75"/><path d="M-129 108Q0 57 129 108V146H-129Z" fill="{soft}"/><path d="M-92 113H90M-70 130H72" stroke="{accent}" stroke-width="8" stroke-linecap="round"/>',
    'finance' => '<rect x="-142" y="-178" width="222" height="310" rx="28" fill="#fff" stroke="{ink}" stroke-width="12"/><path d="M-91-99H27M-91-47H27M-91 7H-28" stroke="{soft}" stroke-width="16" stroke-linecap="round"/><circle cx="99" cy="72" r="86" fill="{gold}" stroke="{ink}" stroke-width="10"/><text x="99" y="98" text-anchor="middle" font-family="Arial,sans-serif" font-size="88" font-weight="700" fill="{ink}">₹</text><path d="M-91 67L-67 91L-23 44" fill="none" stroke="{accent}" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/>',
    'sport' => '<path d="M-31-135L-13-51L-81-4L-152-4M-13-51L64-12L102 64M-81-4L-57 76L-128 128M64-12L137-89M102 64L167 117" fill="none" stroke="{ink}" stroke-width="25" stroke-linecap="round" stroke-linejoin="round"/><circle cx="-23" cy="-162" r="38" fill="{gold}" stroke="{ink}" stroke-width="10"/><circle cx="150" cy="-140" r="43" fill="{accent}" stroke="{ink}" stroke-width="9"/><path d="M-161-120L-95-156M-174-77L-106-113" stroke="{soft}" stroke-width="13" stroke-linecap="round"/>',
    'digital' => '<rect x="-190" y="-139" width="380" height="244" rx="28" fill="#fff" stroke="{ink}" stroke-width="12"/><rect x="-160" y="-110" width="320" height="187" rx="15" fill="{soft}"/><path d="M-224 128H224L185 164H-186Z" fill="{ink}"/><path d="M-86-10Q0-84 86-10Q0 64-86-10Z" fill="#fff" stroke="{accent}" stroke-width="10"/><circle r="28" fill="{accent}"/><circle cx="9" cy="-9" r="8" fill="#fff"/><path d="M-108 48H108" stroke="{gold}" stroke-width="9" stroke-linecap="round"/>',
    'recovery' => '<circle r="150" fill="{soft}"/><circle r="92" fill="#fff" stroke="{ink}" stroke-width="12"/><path d="M0-62V0L47 32" fill="none" stroke="{accent}" stroke-width="14" stroke-linecap="round"/><path d="M-168 155H168M-123 155V105Q-123 78-94 78H70Q100 78 100 107V155M-134 78L-90 30" fill="none" stroke="{ink}" stroke-width="14" stroke-linecap="round"/><path d="M123-176A104 104 0 0 0 174-38A118 118 0 1 1 123-176Z" fill="{gold}" opacity=".9"/>',
    'travel' => '<path d="M-203 38Q-80-90 16 22T211-28" fill="none" stroke="{accent}" stroke-width="10" stroke-dasharray="15 14"/><path d="M-35-47L18-19L105-103Q122-117 136-104Q149-91 136-74L74 8L105 97Q110 111 97 120Q82 129 72 117L22 43L-63 90Q-75 97-86 88Q-97 77-88 65L-26 4L-93-66Q-103-77-95-91Q-85-107-69-98Z" fill="{ink}" transform="translate(18 10) scale(.82)"/><circle cx="-178" cy="119" r="18" fill="{gold}"/><circle cx="188" cy="-115" r="14" fill="{gold}"/>',
    'compare' => '<rect x="-205" y="-125" width="174" height="250" rx="24" fill="#fff" stroke="{ink}" stroke-width="10"/><rect x="31" y="-125" width="174" height="250" rx="24" fill="{soft}" stroke="{ink}" stroke-width="10"/><circle cx="-118" cy="-54" r="38" fill="{accent}"/><circle cx="118" cy="-54" r="38" fill="{gold}"/><path d="M-151 12H-84M-151 48H-84M84 12H151M84 48H151" stroke="{ink}" stroke-width="11" stroke-linecap="round"/><path d="M-28 0H28M12-18L31 0L12 18" fill="none" stroke="{accent}" stroke-width="11" stroke-linecap="round" stroke-linejoin="round"/>',
    'safety' => '<path d="M0-183L156-123V-14Q156 100 0 178Q-156 100-156-14V-123Z" fill="{soft}" stroke="{ink}" stroke-width="13"/><path d="M-93-12Q0-91 93-12Q0 67-93-12Z" fill="#fff" stroke="{accent}" stroke-width="10"/><circle r="31" fill="{accent}"/><path d="M-55 96L-20 130L54 47" fill="none" stroke="{ink}" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>',
    'calendar' => '<rect x="-166" y="-159" width="332" height="320" rx="28" fill="#fff" stroke="{ink}" stroke-width="12"/><path d="M-166-78H166M-91-194V-126M91-194V-126" stroke="{ink}" stroke-width="16" stroke-linecap="round"/><path d="M-98-25H-70M-14-25H14M70-25H98M-98 45H-70M-14 45H14M70 45H98" stroke="{soft}" stroke-width="19" stroke-linecap="round"/><circle cx="84" cy="42" r="33" fill="{gold}"/><path d="M0 101V145M-24 123H24" stroke="{accent}" stroke-width="11" stroke-linecap="round"/>',
    'camera' => '<rect x="-187" y="-113" width="374" height="250" rx="34" fill="#fff" stroke="{ink}" stroke-width="13"/><path d="M-106-113L-70-158H26L60-113" fill="{soft}" stroke="{ink}" stroke-width="12" stroke-linejoin="round"/><circle r="88" fill="{accent}" stroke="{ink}" stroke-width="13"/><circle r="54" fill="{soft}"/><circle r="25" fill="{ink}"/><circle cx="119" cy="-55" r="15" fill="{gold}"/><path d="M-154 171L-80 122M152 171L82 122" stroke="{gold}" stroke-width="12" stroke-linecap="round"/>',
];

$palettes = [
    ['bg' => '#eaf4f5', 'panel' => '#ffffff', 'ink' => '#08364b', 'accent' => '#137f88', 'soft' => '#c6e5e1', 'gold' => '#e7bf72'],
    ['bg' => '#f5eee5', 'panel' => '#fffaf3', 'ink' => '#3f3349', 'accent' => '#9a566a', 'soft' => '#e8c8bc', 'gold' => '#d7a34b'],
    ['bg' => '#eaf0fa', 'panel' => '#ffffff', 'ink' => '#152e55', 'accent' => '#3b70a2', 'soft' => '#cad8ef', 'gold' => '#dda650'],
    ['bg' => '#edf4e9', 'panel' => '#fbfff8', 'ink' => '#203f39', 'accent' => '#528676', 'soft' => '#cadfc9', 'gold' => '#dca84e'],
    ['bg' => '#f5ebee', 'panel' => '#fff9fa', 'ink' => '#4a2940', 'accent' => '#a25477', 'soft' => '#ebc9d8', 'gold' => '#d6a54f'],
    ['bg' => '#e8f2f1', 'panel' => '#ffffff', 'ink' => '#063d45', 'accent' => '#168b81', 'soft' => '#b8ddd4', 'gold' => '#e1b65e'],
    ['bg' => '#f4f0e5', 'panel' => '#fffdf5', 'ink' => '#443823', 'accent' => '#997642', 'soft' => '#e9d9aa', 'gold' => '#4f8e8a'],
    ['bg' => '#eceef4', 'panel' => '#ffffff', 'ink' => '#27344c', 'accent' => '#657ba5', 'soft' => '#d4d9e9', 'gold' => '#c99a53'],
];

$hash = hash('sha256', $slug);
$palette = $palettes[hexdec(substr($hash, 0, 2)) % count($palettes)];
$variant = hexdec(substr($hash, 2, 2)) % 3;
$art = strtr($scenes[$scene], [
    '{ink}' => $palette['ink'],
    '{accent}' => $palette['accent'],
    '{soft}' => $palette['soft'],
    '{gold}' => $palette['gold'],
]);
$lines = blogCoverLines($title);
$titleMarkup = '';
foreach ($lines as $index => $line) {
    $safeLine = htmlspecialchars($line, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $titleMarkup .= '<text x="78" y="' . (302 + $index * 48) . '" font-family="Georgia,serif" font-size="39" font-weight="700" fill="' . $palette['ink'] . '">' . $safeLine . '</text>';
}
$safeLabel = htmlspecialchars($sceneLabel, ENT_QUOTES | ENT_XML1, 'UTF-8');
$dotX = 1000 + ($variant * 38);
$dotY = 120 + ($variant * 34);
$rotation = ($variant - 1) * 3;

echo '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="675" viewBox="0 0 1200 675" role="img" aria-label="Custom editorial illustration for ' . htmlspecialchars($title, ENT_QUOTES | ENT_XML1, 'UTF-8') . '">';
echo '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="' . $palette['bg'] . '"/><stop offset="1" stop-color="' . $palette['soft'] . '"/></linearGradient><filter id="shadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="16" stdDeviation="18" flood-color="' . $palette['ink'] . '" flood-opacity=".12"/></filter></defs>';
echo '<rect width="1200" height="675" fill="url(#bg)"/><circle cx="' . $dotX . '" cy="' . $dotY . '" r="230" fill="' . $palette['accent'] . '" opacity=".1"/><path d="M0 560Q210 490 435 570T900 555T1200 535V675H0Z" fill="' . $palette['panel'] . '" opacity=".52"/>';
echo '<rect x="48" y="48" width="520" height="579" rx="36" fill="' . $palette['panel'] . '" opacity=".72" filter="url(#shadow)"/><rect x="604" y="48" width="548" height="579" rx="42" fill="' . $palette['panel'] . '" opacity=".78" filter="url(#shadow)"/>';
echo '<text x="78" y="112" font-family="Arial,sans-serif" font-size="17" font-weight="800" letter-spacing="4" fill="' . $palette['accent'] . '">SENTRA  /  PATIENT GUIDE</text><rect x="78" y="147" width="8" height="34" rx="4" fill="' . $palette['gold'] . '"/><text x="104" y="171" font-family="Arial,sans-serif" font-size="17" font-weight="800" letter-spacing="2" fill="' . $palette['accent'] . '">' . $safeLabel . '</text>';
echo $titleMarkup;
echo '<path d="M78 516H480" stroke="' . $palette['soft'] . '" stroke-width="3"/><text x="78" y="556" font-family="Arial,sans-serif" font-size="15" font-weight="700" letter-spacing="2" fill="' . $palette['ink'] . '">GENERAL EDUCATION</text><text x="78" y="588" font-family="Arial,sans-serif" font-size="14" fill="' . $palette['ink'] . '" opacity=".7">Illustration — not a patient or procedure photo</text>';
echo '<g transform="translate(878 335) rotate(' . $rotation . ')" stroke-linecap="round" stroke-linejoin="round">' . $art . '</g>';
echo '<circle cx="1065" cy="550" r="28" fill="' . $palette['gold'] . '"/><circle cx="1065" cy="550" r="9" fill="' . $palette['ink'] . '"/><path d="M660 108H735M660 126H708" stroke="' . $palette['soft'] . '" stroke-width="7" stroke-linecap="round"/>';
echo '</svg>';
