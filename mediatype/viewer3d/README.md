# 3D / 360° Viewer - TZ Portfolio Addon

A media type for 3D models, 360° panoramas and turntable photos of a product.

# Features

- **3D Model**: turn and zoom a GLB file. On phones, visitors can place it in their room through the camera (AR)
- **360° Panorama**: look around in a photo of a 360° camera, also in full screen
- **Turntable Photos**: drag to turn a product, made from numbered photos
- The page stays fast: the main image is shown first, and the viewer is loaded when a visitor starts it
- The form has a preview, and makes the main image from the view you choose
- In lists, modules and search the main image is shown with a small mark, with the options of the media type **Image**
- Works with the keyboard, and does not turn by itself for visitors who asked for less motion
- All files come from your own site

# How to Use

1. Create or edit an article and choose **3D / 360°** as **Media Type**
2. Open the tab **3D / 360°** and choose what to show:
   - 3D Model: upload a GLB file. For a large file, copy it into the folder `images` by FTP and type its path
   - 360° Panorama: choose an equirectangular photo (twice as wide as high)
   - Turntable Photos: choose the first of the numbered photos, such as `chair-01.jpg`. The others have to be in the same folder
3. Turn the preview and press **Use This View as Main Image**, or choose your own picture in the tab **Image**

# Good to Know

- Keep models below 10 MB. Draco, Meshopt and KTX2 compression work
- 24 to 72 photos make a smooth turn
- **View in Your Space** opens the Google app on Android and AR Quick Look on iPhones. Your site needs HTTPS for it
- Colors and corners can be changed in the CSS of your template with `--tp-3d-bg`, `--tp-3d-radius` and `--tp-3d-accent`

# How to Install

1. Go to Administrator >> Components >> TZ Portfolio >> Add-ons
2. Click Install / Update on the top bar
3. Find 3D / 360° Viewer >> Click "Install Now"

# Libraries

model-viewer (Apache-2.0), Pannellum (MIT), Draco and Basis Universal (Apache-2.0). See `vendor/README.md`.
