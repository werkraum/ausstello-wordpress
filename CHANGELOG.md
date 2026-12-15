# Changelog

## Unveröffentlicht

- Einstellungen: Die Detail-Seite hat eine eigene Zeile „Seite mit Detail-Block“ mit Erklärung;
  zur Auswahl stehen nur Seiten mit dem Block „ausstello Detail-Seite“ (oder `[ausstello_detail]`).
- Einstellungen: Benutzer und Passwort für ein Backend hinter Basic Auth erscheinen erst nach dem
  Haken „Das Backend ist zusätzlich mit Benutzer und Passwort geschützt“, der Benutzer hat ein
  eigenes Feld. Haken entfernen löscht die Zugangsdaten.
- Einstellungen: „Weitere ausstello-Seiten“ nimmt beliebig viele Seiten auf einmal auf („Weitere
  Seite hinzufügen“, „Entfernen“) statt einer neuen Zeile je Speichern. Die Beschreibung nennt
  die Seitenbaukästen, für die die Einstellung gedacht ist.
- Einstellungen: Das Feld „Detail-Präfix“ entfällt. Der Pfad kommt nur noch aus ausstello und
  steht zur Information auf der Einstellungsseite; ein früher von Hand eingetragenes Präfix
  gilt nicht mehr. Er wird jetzt auch übernommen, wenn ausstello die Links für eine andere
  Domain baut (Staging), die Einstellungsseite weist dann nur darauf hin. Abgleich stündlich
  statt zweimal am Tag.
- Plugin-Autoren: artismedia GmbH und werkraum Digitalmanufaktur GmbH.

## 0.1.0

- Block-Editor: Die ausstello-Einstellungen von Liste und Teaser-Liste stehen oben in der
  Seitenleiste und bleiben beisammen. Panels, die Themes oder Plugins an jeden Block hängen,
  erscheinen darunter statt darüber oder zwischen der Darstellung und der Vorauswahl.
- Einstellungen: Das Detail-Präfix kommt automatisch aus ausstello (aus den Termin-Adressen der
  Sitemap, beim Aufruf der Einstellungen und zweimal am Tag). Das Feld bleibt für den Fall, dass
  sich nichts ermitteln lässt; die Detail-Seite gilt automatisch, wenn es nur eine gibt. Rote
  Meldungen oben und am Feld, wenn das Präfix nicht ermittelbar ist, ein von Hand eingetragenes
  nicht 1:1 zu ausstello passt, die Domain nicht stimmt oder die Detail-Seite fehlt.
- Einstellungen: „Listen-Seite“ entfällt. Der „zurück“-Link im Termin nimmt den Browserverlauf
  und sonst die Listen-URL aus ausstello („Veröffentlichung → Integration“). Die Einstellungsseite
  zeigt diese Adresse und meldet rot, wenn sie fehlt oder auf keine Seite mit ausstello-Liste führt.

## 0.0.3

- Editor-Vorschau: Das Skript des Backends läuft auch in der Vorschau, die Filterleiste
  sieht aus wie auf der Seite (geschlossene Aufklappfelder, „ZEITRAUM: ab“) statt
  offener Listen. Bedienen lässt sich die Vorschau weiterhin nicht. Behebt auch die
  durchscheinenden Einträge in den Filterfeldern bei Backends vor der Filterleiste ohne JS.

## 0.0.2

- Editor-Vorschau: Die Filterfelder erscheinen als native Listen, so wie das Backend die
  Filterleiste ohne JavaScript ausliefert. Die Regel gegen das Filter-Overlay bleibt für
  ältere Backends.

## 0.0.1

Erste Version zum Testen auf echten WordPress-Seiten (noch ohne öffentlichen Mirror, also
ohne automatische Updates im WordPress-Admin).

- Ausgabe aus dem ausstello-Backend (Envelope v2): Liste mit Filterleiste, Teaser-Liste und
  Detailseite, als Blöcke im Block-Editor und als Shortcodes für klassischen Editor und
  Seitenbaukästen.
- Detailadressen unter der Listenseite (`/veranstaltungen/<termin>`), Weiterleitung auf die
  richtige Schreibweise, Detail-only-Seiten.
- SEO: Titel, Beschreibung, Canonical, Robots, Open Graph und Twitter für WordPress ohne
  SEO-Plugin, mit Yoast SEO und mit Rank Math.
- Sitemap mit allen Terminen für die WordPress-Sitemap, Yoast SEO und Rank Math.
- Admin-Menü „ausstello“: Einstellungen (Backend-Adresse, Zugangsdaten, Konstanten aus
  `wp-config.php`, Verbindungstest, Cache leeren) und Shortcode-Generator mit gemeinsamem Verlauf.
- CSP-Nonce über den Filter `ausstello_csp_nonce`.
- Update-Prüfung über die GitHub-Releases des öffentlichen Mirrors (greift, sobald es ihn gibt).
- Läuft ab PHP 8.2 und WordPress 6.5.
