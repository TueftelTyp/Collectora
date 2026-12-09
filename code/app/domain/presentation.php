<?php
declare(strict_types=1);
function ct_focus_limit(mixed $value): int {
    ct_fail(!is_int($value)||$value<100||$value>2000,'Beschreibungslänge muss eine ganze Zahl zwischen 100 und 2000 sein.');return $value;
}
function ct_presentation(PDO $db): array {
    $raw=ct_query($db,"SELECT payload FROM ct_options WHERE name='presentation'")->fetchColumn();$data=$raw?json_decode($raw,true,32,JSON_THROW_ON_ERROR):[];
    return ['focusDescriptionLimit'=>ct_focus_limit($data['focusDescriptionLimit']??200)];
}
