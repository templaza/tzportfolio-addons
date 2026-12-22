# Client Proofing - TZ Portfolio Addon

A private page where your client chooses photos: a heart for each favourite, notes, and one button to send the selection.

# Features

- A private link for each client, with an optional password and last day
- Hearts and notes are saved while the client chooses, on a phone too
- A limit for the number of photos
- Email with the chosen file names when the client sends the selection
- File names to paste into the search of Lightroom, and a CSV file with the notes
- Watermark all over the previews
- Your original files never leave your computer: the browser uploads copies of at most 2048 pixels
- Previews are only sent after the check of link, password and date, and search engines are told to stay away

# How to Use

1. Open the **Data Manager** of the add-on in **TZ Portfolio → Add-ons** and click **New**
2. Enter a title and save, then add the photos
3. Copy the link and send it to your client
4. When the selection arrives, open the gallery to copy the file names

The page of the client does not use the template of your site. Set the logo, the colour and a light or dark background in the options of the add-on.

# Good to Know

- A client can always take a screenshot of what they see. Use the watermark if this matters.
- The previews are in `images/tz_portfolio/client_proofing`, in folders with random names. An `.htaccess` file closes them on Apache; on nginx only the random names protect them, so you may want to deny this folder in the configuration.
- To let a client change a selection they have sent, set the status back to **Open**.

# How to Install

1. Go to Administrator >> Components >> TZ Portfolio >> Add-ons
2. Click Install / Update on the top bar
3. Find Client Proofing >> Click "Install Now"
