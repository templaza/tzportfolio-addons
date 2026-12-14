# Changelog

## 1.1.0

**Implemented enhancements:**

- Compatible with TZ Portfolio 5 (Joomla 5 and 6): reads the tables of TZ Portfolio 5 and links to its articles
- An article that is in several categories is listed once, with its main category
- The search limit is a number from 0 to 1000

**Fixed bugs:**

- A search for an exact phrase stopped with a fatal error (a misspelled method name)
- The search words are bound to the query, and the wildcards `%` and `_` typed in a search are taken as plain characters
- The add-on no longer needs the helper class of com_search to filter the results

## 1.0.0

- First release for TZ Portfolio Plus
