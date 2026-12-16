<?php
declare(strict_types=1);
function ct_focus_limit(mixed $value): int {
    ct_fail(!is_int($value)||$value<100||$value>2000,'Beschreibungslänge muss eine ganze Zahl zwischen 100 und 2000 sein.');return $value;
}
function ct_presentation(PDO $db): array {
    $raw=ct_query($db,"SELECT payload FROM ct_options WHERE name='presentation'")->fetchColumn();$data=$raw?json_decode($raw,true,32,JSON_THROW_ON_ERROR):[];
    return ['notices'=>ct_notices($data['notices']??[]),'focusDescriptionLimit'=>ct_focus_limit($data['focusDescriptionLimit']??200)];
}

function ct_notices(mixed $raw): array {
    ct_fail(!is_array($raw),'Ungültige Meldungseinstellungen.');
    $defaults=['info'=>'#2455a4','success'=>'#126650','warning'=>'#925009','error'=>'#a32646'];
    $seconds=$raw['seconds']??6;
    ct_fail(!is_int($seconds)||$seconds<1||$seconds>60,'Anzeigedauer 1 bis 60 Sekunden.');
    $result=['seconds'=>$seconds];
    foreach($defaults as $key=>$fallback){
        $color=$raw[$key]??$fallback;
        ct_fail(!is_string($color)||!preg_match('/^#[0-9a-f]{6}$/iD',$color),'Ungültige Farbe.');
        $result[$key]=$color;
    }
    return $result;
}
