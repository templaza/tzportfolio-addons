# Changelog

## 1.1.0

**Implemented enhancements:**

- Compatible with TZ Portfolio 5 (Joomla 5 and 6)
- The price slider of the search is built on two range inputs with a small script: jQuery UI and jQuery Number (about 560 kB) are removed. It works with the keyboard and without JavaScript
- A search with only a lowest or only a highest price now works, and the whole range of the slider no longer hides articles without a price

**Fixed bugs:**

- A value that is not a number no longer breaks the page on PHP 8
- The prices of the search went into the SQL query as they were typed
- A list of prices with one value was ignored, and the two lists of the search had the same id
- The currency symbol and the title of the field are escaped
