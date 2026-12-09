# Scraper in Alpha 0.2.1

## Deine TMDb-JSON hinzufügen

1. Unter **Scraper** „Scraper aus JSON hinzufügen“ wählen.
2. Die mitgelieferte Datei examples/tmdb-film.koillection.json auswählen. Sie enthält deine neun XPath-Felder als gültiges JSON, ohne die aus dem Chat kopierten HTML-Leerzeichen und Zeilenfortsetzungen.
3. Namen, URL-Präfix und Feldzuordnung in der Vorschau prüfen und speichern. Ein bestehender gleichnamiger Scraper wird nicht überschrieben; gegebenenfalls umbenennen.
4. Im Objekt **Metadaten abrufen** wählen, **TMDb Film** auswählen und eine vollständige Film-URL eingeben. Danach einen Treffer auswählen, Änderungen ankreuzen und speichern.

Dieser HTML-Scraper ist ein URL-Scraper, keine Titelsuche. Die normale TMDB-API-Anbindung bleibt separat verfügbar und benötigt einen eigenen API-Token. Die Beispiel-Selektoren sind übernommen, nicht live gegen TMDb bestätigt. Insbesondere Bewertungen können erst durch JavaScript aufgebaut werden; der Server führt kein Webseiten-JavaScript aus. Der Regisseur-Selektor kann weitere Mitglieder des Filmteams treffen. Fehlende Werte werden beim Vergleich nicht zum Leeren vorhandener Angaben verwendet.

## Format und Grenzen

Koillection: name, namePath, imagePath, urlPattern, dataPaths mit name/path/type/position. XPath-Begrenzer # werden entfernt. Text und Listen werden unterstützt; Listen werden als kommagetrennter Text gespeichert. Verwendet ein bestehendes Zielfeld den Typ Mehrfachauswahl, werden passende vorhandene Optionen übernommen. Bei nicht passenden Optionen diese Felddefinition vor dem Import prüfen.

Die deutschen/englischen Namen Jahr/year, Laufzeit/runtime, Bewertung/rating, Genre, Regisseur/director, Schauspieler/cast, Originaltitel/original title, Handlung/description, Tagline, Autor/author, Verlag/publisher und Hintergrund/backdrop werden zugeordnet. Unbekannte Namen werden mit einer Fehlermeldung abgewiesen, nicht stillschweigend entfernt. Freie Feldzuordnung für beliebige Koillection-Felder und komplette Koillection-Regulärausdrücke sind noch nicht implementiert.

urlPattern muss einen festen HTTPS-Präfix beschreiben; maskierte Punkte, Doppelpunkte und Schrägstriche sind zulässig. Keine beliebigen Regex-Muster. Nur dieselbe Domain und bei importierten URL-Scrapern derselbe Präfix, keine Weiterleitungen, keine privaten IP-Adressen. Maximal 20 eigene Scraper, 1 MB JSON-Import; Felder und XPath-Ausdrücke werden serverseitig geprüft. Eigene Suchscraper mit {query} bleiben möglich. Collectora-JSON verwendet name/url/fields, optional urlOnly und fieldTypes.

## Massenimport und bestehende Objekte

Pro Stapel bis zu 100 eindeutige Titel, Barcodes oder URLs, je eine Zeile. Ein Provider und eine Zielsammlung pro Stapel. Suchangaben werden nacheinander abgearbeitet, um Shared Hosting und Datenquellen zu schonen. Je Angabe stehen alle gelieferten Kandidaten zur Auswahl. Mehrdeutige Treffer müssen ausdrücklich angekreuzt werden. Abbrechen beendet die Browseranfrage und weitere Suchvorgänge; eine bereits gestartete Anfrage auf dem Server kann bis zum Timeout weiterlaufen. Bereits ermittelte Ergebnisse bleiben zur Auswahl.

Übernahme erst nach Abschluss/Abbruch. Vorhandene Namen oder Barcodes in derselben Sammlung werden übersprungen. Dieser Ablauf erstellt neue Objekte; ein automatisches Massen-Überschreiben bestehender Objekte ist nicht implementiert. Bestehende Objekte einzeln mit **Metadaten abrufen** oder **⋯ → Metadaten vergleichen** aktualisieren. Persönliche Daten wie Preis, Zustand, Notizen und Ausleihen werden dabei nicht verändert.

Das Hintergrundbild wird als URL gespeichert und direkt vom Browser geladen. Die Detailansicht verwendet es jetzt tatsächlich. Externe Bilder sind weiterhin von Erreichbarkeit, Browserregeln und Berechtigungen der Bildquelle abhängig; sie werden nicht automatisch lokal archiviert.
