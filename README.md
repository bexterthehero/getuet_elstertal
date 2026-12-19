# Gestüt Elstertal – eigener Code der Webseite

Dieses Repo entspricht dem Ordner `wp-content` der WordPress-Installation,
enthält aber **nur unseren eigenen Code**:

| Ordner | Inhalt |
|---|---|
| `themes/kadence-elstertal/` | Kindthema (Design, Schriften, Animationen) auf Basis von Kadence |
| `mu-plugins/` | Kleine Zusatzfunktionen, die immer aktiv sind |
| `werkzeuge/` | Hilfsskripte, mit denen der Prototyp aufgebaut wurde (werden auf der Live-Seite nicht gebraucht) |

**Nicht im Repo** (bewusst, siehe `.gitignore`):

- WordPress selbst, Kadence und alle Plugins → werden im WordPress-Backend aktualisiert.
- Texte, Seiten, Termine, Anfragen → liegen in der Datenbank und werden im Backend gepflegt.
- Bilder und Videos (`uploads/`) → zu groß für Git, Sicherung per Backup-Plugin (z. B. UpdraftPlus).

## Lokal einrichten (XAMPP)

Im Ordner `C:\xampp\htdocs\gestuet_final\wp-content`:

```
git init
git remote add origin https://github.com/bexterthehero/getuet_elstertal.git
git fetch origin
git reset origin/main     # übernimmt die Historie, lokale Dateien bleiben unverändert
git status                # zeigt, was sich lokal gegenüber GitHub geändert hat
```

## Typischer Ablauf bei einer Änderung

1. Datei im Kindthema ändern, im Browser unter `http://localhost/gestuet_final` prüfen.
2. `git add -A` und `git commit -m "Kurz beschreiben, was geändert wurde"`
3. `git push`
4. Auf der Live-Seite: per SSH `git pull` im Ordner `wp-content` (falls der Hoster das anbietet)
   oder den Ordner `themes/kadence-elstertal` per FTP hochladen.

Vor jedem Update auf der Live-Seite ein Backup machen.
