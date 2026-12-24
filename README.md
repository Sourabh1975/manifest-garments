# Manifest Garments

[Live theme demo](https://sourabh1975.github.io/manifest-garments/) · [Catalogue](https://sourabh1975.github.io/manifest-garments/catalogue.html) · [WordPress downloads](https://github.com/Sourabh1975/manifest-garments/releases/latest)

GitHub Pages पर sample catalogue और bulk quantity preview देख सकते हैं। Demo में orders और payments बंद हैं। WooCommerce checkout और order management के लिए नीचे दिए गए WordPress installation steps इस्तेमाल करें।

महिलाओं के कपड़ों का wholesale catalogue, [Storefront](https://wordpress.org/themes/storefront/) की custom child theme और [WooCommerce](https://wordpress.org/plugins/woocommerce/) के लिए bulk ordering plugin.

[Desktop preview](Preview.jpg) · [Mobile preview](Mobile.png) · [Size picker](Bulk-order.png)

[Product cards](Product-cards.jpg) · [Product details](Product-page.jpg) · [Mobile product page](Product-mobile.jpg)

## पहले से installed theme को 1.2.0 पर update करना

[Quick order preview](Quick-order.jpg) · [Mobile list](Quick-order-mobile.png)

1. मौजूदा site का backup लें। **Appearance → Themes → Add New Theme → Upload Theme** में [manifest-garments.zip](https://github.com/Sourabh1975/manifest-garments/releases/latest/download/manifest-garments.zip) upload करें। **Install Now → Replace current with uploaded** चुनें। Storefront और पहले से active Manifest Bulk Orders plugin को रखें।
2. Homepage पर चार factory banners के लिए arrows या swipe इस्तेमाल करें। **Appearance → Customize → Manifest Garments** से हर photo बदल सकते हैं। अगर पहले अपनी campaign image चुनी थी तो पहली slide पर वही रहेगी। उसे हटाने से included stitching photo वापस आएगी।
3. **Quick order** से list में SKU, sizes, colours और per-piece rates दिखते हैं। हर design के **Bulk order** में quantity भरें। Grid button से photo cards दिखेंगे। Layout उसी browser tab में याद रहता है।
4. Search में पूरा product या variation SKU डालने पर WooCommerce में उस design का page खुलता है। Demo में मिलते हुए designs दिखते हैं।
5. पुराने banners दिखें तो site cache साफ करके एक नए browser में homepage और catalogue दोबारा जाँचें।

## Product cards और details

- **Products → Edit → Product data → General** में **Catalogue photo title** भरने से main photo पर Manifest का नाम, छोटा design title, fabric और WooCommerce price दिखेंगे। 2–3 शब्दों का title रखें। अपनी तैयार catalogue artwork दिखाने के लिए field खाली रखें। 3:4 portrait photo बेहतर है।
- **Attributes** में Colour या Color, Size और Fabric या Material जोड़ें। इनको product page पर visible रखें। Colour और Size की हर उपलब्ध variation पर price, SKU, stock और matching image लगाएँ। बाकी photos को Product gallery में रखें। Grid में पहले 5 colour dots और 5 sizes दिखेंगे। पूरी list product page पर मिलेगी। अगर आपका रंग अलग है तो developer `mg_swatch_colour` filter से उसका hex code दे सकता है।
- **Appearance → Customize → Manifest Garments → WhatsApp for header and product enquiries** में country code सहित अपना business number बदल सकते हैं। Header का **WhatsApp Us** और product enquiries एक ही नंबर पर जाते हैं। खाली छोड़ने पर WhatsApp recipient retailer चुनेगा। **Add to enquiry** से designs एक local list में जुड़ेंगे। Retailer list review करके copy कर सकता है या WhatsApp में भेज सकता है। Enquiry अपने आप send नहीं होती और WooCommerce में order नहीं बनाती।
- **Bulk order** से असली cart में quantities जुड़ती हैं। एक सटीक combination चुनने पर उसी की quantity भरी मिलेगी। कई options चुनने पर हर row की quantity अलग दर्ज करें। **Show all** से उसी design के अन्य विकल्प भी मिलेंगे।
- Prices WooCommerce से आती हैं। GST अलग से लगने पर ही अपनी tax configuration और price display suffix में सही label रखें।
- पहले से बने products को theme update बदलता नहीं है। Existing products पर attributes और variation photos जोड़ें। Sample import existing SKUs छोड़ देता है।

## इस PC पर preview

[Local store खोलें](http://127.0.0.1:8787/)। Server बंद हो तो इसी folder में `Start-Preview.cmd` पर double-click करें। Preview के दौरान वह window खुली रखें। यह PC पर बनी test copy है। इसे internet पर host न करें।

[Local WordPress admin](http://127.0.0.1:8787/wp-admin/) का login इस PC पर ही रखें। Local preview का launcher, PHP, WordPress, SQLite database और test orders Git में शामिल नहीं हैं। नए setup के लिए नीचे दिए गए installation steps इस्तेमाल करें।

## अपनी WordPress site पर लगाएँ

पहले staging पर दोनों ZIP जाँचें। PHP 8.0 या नया और WordPress 6.5 या नया इस्तेमाल करें। चुने हुए WooCommerce version की requirements भी जाँचें।

1. **Appearance → Themes → Add New Theme** में Storefront install करें और installed रहने दें। Parent files बदलने की ज़रूरत नहीं है। [WordPress child themes guide](https://developer.wordpress.org/themes/advanced-topics/child-themes/) में parent और child का संबंध समझाया गया है।
2. **Plugins → Add New Plugin** में WooCommerce install करके activate करें। इसकी Shop, Cart, Checkout और My Account pages configure करें। Store address, currency, shipping और payments अपने business के अनुसार रखें।
3. **Plugins → Add New Plugin → Upload Plugin** से [manifest-bulk-orders.zip](https://github.com/Sourabh1975/manifest-garments/releases/latest/download/manifest-bulk-orders.zip) install करके activate करें।
4. **Appearance → Themes → Add New Theme → Upload Theme** से [manifest-garments.zip](https://github.com/Sourabh1975/manifest-garments/releases/latest/download/manifest-garments.zip) install करके activate करें। दोनों ZIP को अलग-अलग upload करें।
5. **Settings → General** में Site Title को Manifest Garments रखें। **Settings → Reading** में homepage पर latest posts या एक खाली static Home page रख सकते हैं। Home page का अपना content हो तो वह catalogue के नीचे आएगा। Shop page अलग रखें।

## अपना catalogue बनाना

- **Products → Categories** में हर category की portrait thumbnail लगाएँ। Home पर पहली छह non-empty top-level categories और सबसे नए 8 products दिखते हैं। बाकी designs Shop में मिलेंगे।
- **Products → Add New** में अलग sizes के लिए Variable product चुनें। Attributes में Size जोड़ें, जैसे S, M, L, XL, XXL। “Used for variations” चुनें। Variations generate करके हर size की wholesale price और stock भरें। Colour भी हो तो हर size और colour की अलग variation बनाएँ। “Any size” जैसे wildcard विकल्प product page से चुने जाते हैं।
- Saree जैसे single-size design के लिए Simple product रखें। एक piece की wholesale price डालें। Product photos के लिए 4:5 portrait अच्छा रहेगा।
- **WooCommerce → Settings → Products → General → Manifest Bulk Orders** में minimum pieces तय करें। Default 6 है। 1 रखने से single-piece orders मिलेंगे। यह minimum पूरे cart पर लागू है। उदाहरण के लिए एक design की 2 S और 1 M के साथ दूसरे design की 3 L कुल 6 हैं।
- **Appearance → Customize → Manifest Garments** से hero photo, heading, description, button और announcement बदलें। Factory banners के लिए 16:9 landscape photos चुनें। Heading और buttons अलग panel में हैं। Logo **Site Identity** से बदल सकते हैं। **Appearance → Menus** में Manifest footer links location से अपनी contact और policy pages जोड़ें।
- WooCommerce के New Arrivals में latest date और Best Sellers में popularity sorting लगती है। Wishlist केवल उसी browser में save होती है। Prices public हैं। Retailer verification या अलग-अलग ग्राहकों की अलग rates शामिल नहीं हैं।

## Sample designs और live होने से पहले

Test store में **Appearance → Manifest samples → Publish sample catalogue** चुनने पर 6 categories और 12 products publish होंगे। Import वैकल्पिक है। Sample orders सच में WooCommerce में दर्ज होते हैं। असली store पर sample catalogue import न करें। पहले से import कर चुके हैं तो `Manifest Demo` tag या `MG-DEMO-` SKU से sample products पहचानकर हटाएँ। Categories की तस्वीरें भी अपनी लगाएँ।

Demo में prices ₹ में हैं। Pan-India Shipping, free delivery और cash on delivery सिर्फ local test settings हैं। ZIP install करने पर आपकी payment या shipping settings नहीं बदलतीं। Live करने से पहले सही stock, wholesale rates, taxes, delivery zones, payment methods, contact details और policies configure करें। Guest checkout और account settings अपनी ज़रूरत के अनुसार चुनें। Test order और confirmation email जाँच लें। WooCommerce में site visibility भी जाँचें।

## Developer notes

- GitHub Pages publishes the static files under `main` → `/docs`. The checked-in demo can be served directly with any static server. No WordPress database is distributed.
- To refresh these files, start a local WordPress test store at `http://127.0.0.1:8787/` with the packaged samples, plain permalinks and the bulk plugin. With Node 22 or newer run `npm --prefix demo ci` and `npm --prefix demo run build`, review `docs/` and commit the updated demo. The export expects exactly 12 tagged sample designs.

- Theme sources are in [manifest-garments](manifest-garments/). The separate [plugin](manifest-bulk-orders/) validates the cart minimum on the server for classic checkout and the WooCommerce Store API. Keep it active to enforce the minimum.
- [Image prompts and paths](Photography.md) document the built-in Imagegen samples in [assets/images](manifest-garments/assets/images/). DM Sans and Newsreader are served locally with their licences under assets/fonts.
- Tested locally with WordPress 7.2, Storefront 4.6.2, WooCommerce 11.4.1 and PHP 8.3.38. The local server disables outbound mail. Its SQLite preview logged WooCommerce analytics interval warnings on the admin dashboard. Use a supported database on your host and verify reporting there. No real payment gateway or shipping service was connected.
