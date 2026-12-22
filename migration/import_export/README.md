# Import / Export - TZ Portfolio Addon

Your portfolio as a CSV file, and the way over from SP Simple Portfolio.

# Features

- Export all articles, one category or one status: text, categories, tags, images, gallery, video, dates, author and every extra field
- Edit the file in Excel, LibreOffice or Google Sheets and import it again: new rows become articles, the others can be updated
- Move a portfolio to another site: with full image addresses the new site downloads the images
- Categories and tags that do not exist are created
- Import the items of SP Simple Portfolio, each one only once
- Runs in small steps, with a log of every row

# How to Use

Open **TZ Portfolio → Add-ons → Import / Export → Data Manager**.

# The Columns

Only `title` is needed. Several values in one cell are separated by `|`, a category below another one is written `Architecture > Hotels`, and an extra field has the column `field:Name of the field`.

| Column | Example |
| --- | --- |
| `category`, `secondary_categories` | `Architecture > Hotels` |
| `tags` | `Wood \| Light` |
| `state` | `published`, `unpublished`, `archived` |
| `image` | `images/hotel.jpg` or `https://example.com/hotel.jpg` |
| `gallery` | `images/a.jpg \| images/b.jpg` |
| `video` | an address of YouTube or Vimeo |
| `created`, `publish_up`, `publish_down` | `2026-03-14 09:00:00`, in the time zone of the site |
| `field:Place` (type Location) | `Rua das Flores 12, Porto \| 41.14961 \| -8.61099` |
| `field:Website` (type URL) | `https://example.com \| Project site` |

# How to Install

1. Go to Administrator >> Components >> TZ Portfolio >> Add-ons
2. Click Install / Update on the top bar
3. Find Import / Export >> Click "Install Now"
