# Changelog

## 1.3.0

**Implemented enhancements:**

- Lyrics: a field of the song. With time tags the line that is sung lights up, and a click on a line plays it
- Chords in the lyrics, with shapes for guitar and ukulele, in any key
- Fan chants in the lyrics
- Singers with a color, and a chart that shows who sings what
- New menu item "Songbook": every song with lyrics on one page, also for one category only. `?song=alias` opens it at a song. Songs of albums that the visitor may not open are left out
- The lyrics can be printed

## 1.2.0

**Implemented enhancements:**

- Compatible with TZ Portfolio 5 (Joomla 5 and 6)
- New player built on the audio and video elements of the browser: jPlayer, jQuery and the Glyphicons font are no longer used. Without JavaScript the first song still plays with the controls of the browser
- The player can be used with the keyboard and by screen readers, and follows the colors of the site
- New file types: m4a, aac, oga, opus, wav, flac and mp4
- The songs of an album are chosen in the article form from a list; the albums of a song in the song form
- The custom links open in a small menu instead of a Bootstrap 3 modal
- New files are stored in `media/tz_portfolio/music`; files in the folder of TZ Portfolio Plus still play and are never removed

**Fixed bugs:**

- The files of a song were named by a hidden field of the form, so any file of the site could be given and removed: the files now come from the stored record and the uploads only
- Uploads are checked by what the file is, not by the type the browser sends
- Titles, descriptions, pictures and links are checked when saved and again when shown
- Two players on one page no longer share one id

**Removed:**

- The options "Legal MIME Types" and "Enable Glyphicon Font"
- The playlist layout for the module of TZ Portfolio Plus

## 1.1.3 (2023-04-12)

**Fixed bugs:**

- Sort songs ordering in back-end