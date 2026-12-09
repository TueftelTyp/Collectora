# Drittanbieter und Integrationen

## Barcode-Bibliothek

ZXing JavaScript Library 0.21.3 wird als lokale Datei `public/assets/vendor/zxing.min.js` ausgeliefert. Sie ist der in Demo 8.8 vorgesehene Fallback für Browser ohne passenden nativen BarcodeDetector. Es erfolgt kein CDN-Aufruf zur Laufzeit.

- Projekt: https://github.com/zxing-js/library
- Bezugsquelle der unveränderten UMD-Datei: https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js
- Apache-2.0-Lizenz: `public/assets/vendor/ZXING-LICENSE.txt`

## Metadatendienste

Die jeweilige Quelle wird beim Import im Objekt gespeichert. Für TMDB, Discogs und RAWG sind eigene Zugangsdaten des Betreibers erforderlich. Die Zugangsdaten bleiben serverseitig und werden nur bei einem vollständigen Systembackup mitgesichert.

- TMDB: https://developer.themoviedb.org/docs/authentication-application und https://developer.themoviedb.org/docs/search-and-query-for-details
- Discogs: https://www.discogs.com/developers
- RAWG: https://api.rawg.io/docs/
- Open Library: https://openlibrary.org/developers/api
- Google Books: https://developers.google.com/books/docs/v1/using

This product uses the TMDB API but is not endorsed or certified by TMDB.

Die Nutzung der externen Dienste setzt deren Bedingungen, Zugang und Verfügbarkeit voraus. Lokale Test-Fixtures prüfen Request-Aufbau und Antwortzuordnung; sie ersetzen keine erfolgreiche Anfrage mit gültigen API-Schlüsseln. Die ursprünglichen Demo-Bildmaterialien wurden aus der vom Nutzer bereitgestellten Demo übernommen; die mitgelieferte LICENSE-Datei klärt deren ursprüngliche Rechte nicht abschließend.
