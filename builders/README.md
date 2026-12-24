# TZ Portfolio for Page Builders

Shows projects of TZ Portfolio in Astroid, SP Page Builder and YOOtheme Pro. It is a Joomla package with three plugins, not an add-on of TZ Portfolio.

# Features

- **Astroid**: the widgets **Projects** and **Project** in the Layout Builder, in the group TZ Portfolio
- **SP Page Builder**: the addons **TZ Portfolio: Projects** and **TZ Portfolio: One Project**
- **YOOtheme Pro**: projects as dynamic content, one project or a list, with title, texts, images, category, tags and all extra fields
- Projects by category and tag, picked by hand, or related to the project of the page
- Three layouts for several projects: cards, text over the image, list. Columns for computers, tablets and phones
- Extra fields of TZ Portfolio in every layout
- The access levels, the publishing dates and the add-on Password apply as in TZ Portfolio

# How to Use

## Astroid

1. Open the template options and go to **Layout**
2. Add an element and choose **Projects** or **Project** from the group TZ Portfolio

## SP Page Builder

1. Open a page in SP Page Builder
2. Add an addon from the group TZ Portfolio

## YOOtheme Pro

1. Open an element and go to **Advanced → Dynamic Content**
2. Choose **Projects** or **Project** from the group TZ Portfolio, then map the fields

# How to Install

1. Install TZ Portfolio 5 first
2. Zip the content of this folder and install it in **System → Install → Extensions**. The three plugins start enabled

A plugin for a builder that is not on the site does nothing.

# Change the Layout

Copy `projects.php` or `project.php` from `plugins/system/tz_portfolio_builders/tmpl` to `templates/YOUR_TEMPLATE/html/plg_system_tz_portfolio_builders` and edit the copy.
