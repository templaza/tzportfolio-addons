# AI Assistant - TZ Portfolio Addon

Suggests image captions, a description and a case study draft while you edit a project.

# Features

- Captions for the main image and the image gallery, also used as alternative text
- A meta description for search engines and a short introduction
- A first draft of a case study: challenge, solution and results. It goes into the add-on **Case Study** when it is installed, otherwise into the text
- Writes in the language of the project
- Every suggestion can be edited first. Nothing changes until you use it and save
- Claude, or another service with an OpenAI-compatible API (OpenAI, Gemini, Ollama)
- You use your own API key

# How to Use

1. Create an API key at your AI service, and set a spend limit there. For Claude: https://platform.claude.com
2. Go to **TZ Portfolio → Add-ons → AI Assistant** and enter the key
3. Open a project in the administrator, go to the tab **AI Assistant**, write some notes and press **Suggest**

# Good to Know

- The tab is only in the administrator, for people who may create or edit articles
- The title, category, tags, text and your notes are sent to the AI service, and small copies of the images for captions. This happens only when somebody presses **Suggest**
- The key is stored in the database of your site and never shown again
- With Claude Opus 5.6 and Claude Sonnet 5.6, a request that the model declines is passed on to another Claude model automatically
- Check the facts. Gaps in a draft are marked with [square brackets]

# How to Install

1. Go to Administrator >> Components >> TZ Portfolio >> Add-ons
2. Click Install / Update on the top bar
3. Find AI Assistant >> Click "Install Now"
