# Graph Report - lovecosmetics-widgets  (2026-12-22)

## Corpus Check
- 420 files · ~236,513 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 1, .ini 1)

## Summary
- 2967 nodes · 5059 edges · 255 communities (54 shown, 201 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 145 edges (avg confidence: 0.83)
- Token cost: 368,655 input · 0 output

## Graph Freshness
- Built from commit: `a33b48a2`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Breadcrumbs
- Deal
- Order_Summary
- Page_Content
- Part
- JSON Page Builder
- Account
- Article
- README Project Docs
- Cart
- Environment & WP-CLI Config
- Contacts
- Product_Query
- Tiered_Method
- Product_Main
- Context
- Catalog_Request
- Product_Collection
- Posts
- Catalog Facets & Filters
- Elementor\Controls_Manager
- Brand_Profile
- Product Variation Script
- Product_Card
- Promotions
- Footer
- Header
- Assets
- table/class-widget.php
- LoveCosmetics\Widgets\Widget_Base
- Brands
- Card_Data
- import.php
- Chip
- Carousel Scroll JS
- Rest_Controller
- Attribute_Display_Field
- Gift_Cards
- .render
- Page_Head
- FAQ Widget & JSON-LD
- Phone_Field
- Photo_Banners
- Hero
- Kit_Sync
- Fetch Script (Python)
- Wishlist JS
- .handle
- Term_Swatch_Fields
- Tag
- Back_In_Stock_Email
- Guide_Parser
- variation-swatches.php
- Subscribe_Controller
- stock-alert.js
- Expert_Tip
- Catalog JS (Drawer/Forms)
- Account Context
- mega-menu.js
- Notifier
- Certificates
- Header Menu JS
- Categories
- Search_Controller
- Plugin
- Address_Fields
- Cart JS
- Split
- Term_Context
- Track_Layout
- emails.php
- 404 Settings Page
- Form
- Product_Tabs
- Autoloader
- Features
- Manager_Gateway
- Yoast_Variables
- Product Reviews JS
- card.js
- Copy Code JS
- product-brands.php
- 404 Settings
- .selected
- Product Tabs JS
- Serum & Ingredients Images
- Hair Oil & Routine Images
- Body Scrub & Cleansing Images
- Glass Dropper Serum Images
- Footer Subscribe JS
- Pink Essence & Peptide Images
- Deploy Script
- Checkout
- Cleansing & SPF Category Images
- Toner Category Images
- Sheet Mask Lifestyle Images
- Texture & Vegan Cream Images
- Cleanser & Gift Set Images
- Glow Serum Images
- Sheet Mask Packet Images
- Enzyme Powder & Scrub Images
- Screenshot Script
- WP Wrapper Script
- Deal Chip Icon
- Glow Chip Icon
- Korea Chip Icon
- Cream Category Image
- Makeup Category Image
- Mask Category Image
- Sunscreen Lifestyle Image
- Store Interior Image
- Peach Essence Image
- Lador Hair Perfume Image
- VT Vitamin C Image
- SPF Sun Lotion Image
- Term_Query
- Copy
- Shop_Redirect
- category-tree.php
- Catalog
- Quick_Answer
- .get_keywords
- Stock_Alerts
- Buy_Link
- Gift_Note
- catalog/class-widget.php
- sample-delivery.php
- Product_Reviews
- Term_Swatch
- Field_Groups
- Stores
- Доставка и оформление заказа
- Item_Data
- checkout/script.js
- Settings
- analytics.js
- .__construct
- Info_Cards
- Order_Box
- Swatch_Group
- Store
- Page_Events
- .register_hooks
- Free_Threshold
- .parts
- Brand
- passwordless.php
- phone-input.js
- header/class-widget.php
- Event_Queue
- .currency
- Components
- Shipment
- .request
- Description_Sections
- stock-alerts.php
- Profile_Fill
- Token_Output
- Canonical
- Tracker
- analytics-seo.php
- Sitemap
- Rest_Controller
- Category_Tree
- Auth_Controller
- Code_Email
- .confirm
- Password_Off
- Not_Found
- Store_Choice
- Sources
- .current
- Texts
- Yoast_Product
- Payment_State
- evropochta-picker.js
- Settings_Page
- Not_Found
- .render
- Current_Email
- .from_order
- Router
- Image_Alt
- init
- Wishlist
- Code_Store
- Settings_Page
- Client
- Indexing
- .count
- Templates
- .register_hooks
- .register_hooks
- Kit_Sync
- evropochta.php
- .register_hooks
- Widget_Base
- Free_Shipping_Note
- Yoast_Robots_Txt
- swatches.js
- .resolve
- Rate_Limit
- Review_Form
- .with_term
- yoast-settings.php
- delivery-methods.php
- Yoast_Sitemap
- Rate_Note
- Cart_Count
- Mega_Menu
- Contact_Validator
- Settings
- class-term-query.php
- Free_Threshold_Setting
- .rows
- Callback_Note

## God Nodes (most connected - your core abstractions)
1. `Widget_Base` - 46 edges
2. `Catalog` - 38 edges
3. `Hero` - 31 edges
4. `Header` - 30 edges
5. `Deal` - 25 edges
6. `Catalog_Request` - 23 edges
7. `Posts` - 23 edges
8. `Assets` - 22 edges
9. `Yoast_Variables` - 21 edges
10. `Cart` - 20 edges

## Surprising Connections (you probably didn't know these)
- `Оформление заказа (LC чекаут)` --references--> `Phone_Countries`  [INFERRED]
  docs/spec/delivery-checkout.md → plugin/lovecosmetics-widgets/includes/checkout/class-phone-countries.php
- `Сайт в целом` --references--> `Term_Lead`  [INFERRED]
  docs/spec/site.md → plugin/lovecosmetics-widgets/includes/components/class-term-lead.php
- `Purcell 82% High Dose Peptide Formula bottle (hero image)` --semantically_similar_to--> `Pink lotion bottle with blank Korean-label (product mockup)`  [INFERRED] [semantically similar]
  tools/data/design-img/p-hero-purcell-peptide.webp → tools/data/design-img/p-milk-pink.webp
- `Dewy Glow pink essence toner pads jar with tweezers` --semantically_similar_to--> `Pink lotion bottle with blank Korean-label (product mockup)`  [INFERRED] [semantically similar]
  tools/data/design-img/p-pads-jar.webp → tools/data/design-img/p-milk-pink.webp
- `Hydration gift set in pink box (serum, cream, toner, sheet mask)` --semantically_similar_to--> `Cleansing Foam tube (soft pink, 120ml)`  [INFERRED] [semantically similar]
  tools/data/design-img/p-giftset.webp → tools/data/design-img/p-cleanser.webp

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Checkout flow: shipping by total, payment restriction, phone validation, callback note** — readme_lc_checkout_widget, readme_order_total_shipping, readme_shipping_payment_restriction, readme_phone_field, readme_callback_note [EXTRACTED 1.00]
- **Site deploy pipeline: page build, demo cleanup, shop redirect** — readme_deploy, readme_page_builder, readme_cleanup_demo, readme_shop_redirect [EXTRACTED 1.00]
- **Lifestyle routine imagery (body, cleansing, routine, sheet mask)** — tools_data_design_img_l_body, tools_data_design_img_l_cleansing, tools_data_design_img_l_routine, tools_data_design_img_l_sheetmask [INFERRED 0.75]
- **Catalog category thumbnails (cream, makeup, mask, cleansing, SPF)** — tools_data_design_img_c_cat_kremy_cream_jar, tools_data_design_img_c_cat_makiyazh_lip_gloss_tubes, tools_data_design_img_c_cat_maski_gel_mask_tube, tools_data_design_img_c_cat_ochishhenie_cleansing_foam_tube, tools_data_design_img_c_cat_spf_sun_primer_tube [INFERRED 0.85]
- **Serum product images** — tools_data_design_img_p_serum_clear, tools_data_design_img_p_serum_pink, tools_data_design_img_p_serum_red [INFERRED 0.85]
- **Shop promo chip icons (deal, glow, korea)** — plugin_lovecosmetics_widgets_assets_img_chips_deal_hourglass_chip, plugin_lovecosmetics_widgets_assets_img_chips_glow_droplet_chip, plugin_lovecosmetics_widgets_assets_img_chips_korea_hibiscus_chip [INFERRED 0.85]

## Communities (255 total, 201 thin omitted)

### Community 4 - "Part"
Cohesion: 0.07
Nodes (10): Page_Flag, Page_Flags, Page_Widgets, {closure#1}(), Output, Part, Parts, Settings_Page (+2 more)

### Community 5 - "JSON Page Builder"
Cohesion: 0.06
Nodes (13): Page_Command, Page_Writer, Ref_Resolver, Spec_Compiler, lcd_build_pages(), lcd_id(), lcd_menu(), lcd_menu_item() (+5 more)

### Community 6 - "Account"
Cohesion: 0.06
Nodes (5): Dashboard, Hooks, Nav_Icons, Order_Status, Account

### Community 7 - "Article"
Cohesion: 0.05
Nodes (6): Article_Box, Article_Meta, {closure#1}(), Toc, Yoast_Schema, Article

### Community 8 - "README Project Docs"
Cohesion: 0.05
Nodes (35): Archive page templates (category, brand, product, blog), Blog module (Toc, Reading_Time, Article_Meta, Article_Box), Brand caption field and brand profiles import, Checkout\Callback_Note, Card filters lcw/card/wishlist_html and lcw/card/quick_view_html, Catalog snapshot import (tools/import), Stepped checkout layout (Context, Templates, Shipping_Options, Field_Groups), cleanup-demo.php (remove old theme demo content) (+27 more)

### Community 9 - "Cart"
Cohesion: 0.07
Nodes (6): Line_Price, Mini_Cart, Price_View, Totals, Sale, Cart

### Community 10 - "Environment & WP-CLI Config"
Cohesion: 0.07
Nodes (33): depends_on, entrypoint, environment, image, profiles, user, volumes, environment (+25 more)

### Community 11 - "Contacts"
Cohesion: 0.07
Nodes (5): Map_Embed, Social_Networks, Store_Contacts, Widget_Settings, Contacts

### Community 12 - "Product_Query"
Cohesion: 0.08
Nodes (5): Product_Query, Catalog, lcgc_media_id(), lcgc_save(), {closure#3}()

### Community 13 - "Tiered_Method"
Cohesion: 0.06
Nodes (7): Shipping_Progress, Courier_Method, Method, Package_Sum, Payment_Rules, Tiered_Method, Tiers

### Community 14 - "Product_Main"
Cohesion: 0.10
Nodes (3): Gallery_View, Swatches_View, Product_Main

### Community 21 - "Brand_Profile"
Cohesion: 0.12
Nodes (5): Brand_Fields, Brand_Profile, lcc_demo_posts(), lcc_ids_by_slug(), lcc_restore_brands()

### Community 22 - "Product Variation Script"
Cohesion: 0.25
Nodes (19): applyVariation(), boot(), chosenAttrs(), forgetJqData(), init(), initSticky(), isComplete(), markAvailability() (+11 more)

### Community 27 - "Assets"
Cohesion: 0.12
Nodes (3): Assets, Woo_Skin, Text

### Community 33 - "import.php"
Cohesion: 0.24
Nodes (10): lc_image(), lc_import_attributes(), lc_import_products(), lc_import_terms(), lc_log(), lc_money(), lc_product_attributes(), lc_product_by_src() (+2 more)

### Community 35 - "Carousel Scroll JS"
Cohesion: 0.30
Nodes (13): hookElementor(), init(), atEnd(), atStart(), buildDots(), go(), maxScroll(), pages() (+5 more)

### Community 36 - "Rest_Controller"
Cohesion: 0.15
Nodes (3): Rest_Controller, Store, Wishlist

### Community 42 - "Phone_Field"
Cohesion: 0.08
Nodes (5): Оформление заказа (LC чекаут), Profile_Form, Phone_Countries, Phone_Field, Phone_Number

### Community 45 - "Kit_Sync"
Cohesion: 0.16
Nodes (3): Settings_Page, Token_Sanitizer, Token_Schema

### Community 46 - "Fetch Script (Python)"
Cohesion: 0.25
Nodes (3): all_pages(), get(), save()

### Community 47 - "Wishlist JS"
Cohesion: 0.36
Nodes (10): boot(), clean(), loadPage(), readLocal(), removeFromPage(), render(), save(), setPageState() (+2 more)

### Community 48 - ".handle"
Cohesion: 0.14
Nodes (3): Contact_Controller, Contact_Mail, Form_Settings

### Community 52 - "Guide_Parser"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), Guide_Parser, Guide_View

### Community 55 - "stock-alert.js"
Cohesion: 0.20
Nodes (18): buildDialog(), el(), isOn(), openDialog(), render(), showError(), showNotice(), submitGuest() (+10 more)

### Community 56 - "Expert_Tip"
Cohesion: 0.09
Nodes (3): Author_Profile, Author_Card, Expert_Tip

### Community 58 - "Catalog JS (Drawer/Forms)"
Cohesion: 0.39
Nodes (7): formUrl(), init(), initAll(), initDrawer(), initForms(), initMore(), submit()

### Community 62 - "mega-menu.js"
Cohesion: 0.44
Nodes (8): boot(), close(), filterBrands(), headerBottom(), init(), jumpToLetter(), open(), showPane()

### Community 65 - "Header Menu JS"
Cohesion: 0.35
Nodes (11): boot(), close(), goBack(), goTo(), init(), open(), resetScreens(), setOpenerState() (+3 more)

### Community 69 - "Address_Fields"
Cohesion: 0.08
Nodes (3): Address_Fields, Shipping_Options, Templates

### Community 70 - "Cart JS"
Cohesion: 0.48
Nodes (5): scheduleUpdate(), send(), step(), submit(), swap()

### Community 78 - "Form"
Cohesion: 0.22
Nodes (6): hookElementor(), init(), tick(), initAll(), boot(), Form()

### Community 85 - "Product Reviews JS"
Cohesion: 0.70
Nodes (4): boot(), init(), openForm(), showMore()

### Community 87 - "card.js"
Cohesion: 0.36
Nodes (4): setDiscount(), setPrice(), setStock(), setText()

### Community 89 - "product-brands.php"
Cohesion: 0.24
Nodes (4): lcpb_brand_index(), lcpb_match(), lcpb_words(), {closure#4}()

### Community 93 - "Product Tabs JS"
Cohesion: 0.83
Nodes (3): boot(), init(), select()

### Community 95 - "Serum & Ingredients Images"
Cohesion: 0.50
Nodes (4): Serums category image, Guaiazulene Serum (CU Dr. Solution, calming serum for sensitive skin), Ingredients flat-lay image (peach, rice, serum dropper, rose), Natural actives story: rice powder and peach (botanical ingredients brand narrative)

### Community 96 - "Hair Oil & Routine Images"
Cohesion: 0.50
Nodes (4): Hair care category image, Wonder Hair Oil (Lador, 100 ml dropper bottle, professional salon care), Routine lifestyle image (applying facial oil from dropper), Dropper oil application step in daily routine

### Community 97 - "Body Scrub & Cleansing Images"
Cohesion: 0.50
Nodes (4): Body care lifestyle image (body scrub), Brown sugar body scrub (NOURISH jar, shoulder exfoliation ritual), Cleansing lifestyle image (face foam cleanser), Facial foam cleansing ritual (cleanser lathered on cheek)

### Community 98 - "Glass Dropper Serum Images"
Cohesion: 0.67
Nodes (4): Bare N17 Ceramide Serum 18ml clear glass pump bottle, Pink frosted glass dropper serum bottle with blank label, Lumina red glass dropper serum bottle, Hue Toner hydrating and glowing 180ml pink bottle

### Community 101 - "Pink Essence & Peptide Images"
Cohesion: 0.67
Nodes (3): Purcell 82% High Dose Peptide Formula bottle (hero image), Pink lotion bottle with blank Korean-label (product mockup), Dewy Glow pink essence toner pads jar with tweezers

### Community 137 - "category-tree.php"
Cohesion: 0.42
Nodes (8): {closure#1}(), {closure#2}(), lcct_apply(), lcct_fold(), lcct_products(), lcct_remove(), lcct_resolve(), lcct_term()

### Community 143 - "Gift_Note"
Cohesion: 0.09
Nodes (5): Email_Field, Cart_Item, Gift_Cards, Gift_Note, Purchase

### Community 153 - "Доставка и оформление заказа"
Cohesion: 0.07
Nodes (22): Аккаунты покупателей, Контакты, Белпочта — только после оплаты через ЕРИП, Бесплатная доставка в шапке, Доставка и оформление заказа, Европочта до отделения, Европочта курьером, Как это настроено в WooCommerce (+14 more)

### Community 157 - "analytics.js"
Cohesion: 0.29
Nodes (16): boot(), cardItem(), checkoutParams(), chosenPaymentLabel(), flushLists(), listParams(), markSent(), readJson() (+8 more)

### Community 164 - ".register_hooks"
Cohesion: 0.12
Nodes (3): Evropochta, Store_Picker, Stores_Controller

### Community 169 - "phone-input.js"
Cohesion: 0.44
Nodes (13): bind(), byCode(), country(), format(), national(), parts(), problem(), reformat() (+5 more)

### Community 172 - ".currency"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#2}(), Currency_Code, Schema_Currency

### Community 186 - "Category_Tree"
Cohesion: 0.36
Nodes (3): Category_Tree, {closure#1}(), {closure#2}()

### Community 200 - "evropochta-picker.js"
Cohesion: 0.50
Nodes (7): bind(), fillStores(), init(), key(), load(), option(), scan()

### Community 208 - "init"
Cohesion: 0.46
Nodes (6): boot(), init(), applyKind(), applySum(), checked(), replay()

### Community 214 - ".count"
Cohesion: 0.14
Nodes (9): lc_reviews_apply(), lc_reviews_revert(), {closure#1}(), lc_apply(), lc_candidates(), lc_make_variable(), lc_remember(), lc_revert() (+1 more)

### Community 226 - "swatches.js"
Cohesion: 0.39
Nodes (6): caption(), edges(), prime(), primeAll(), revealChecked(), showCaption()

### Community 233 - "yoast-settings.php"
Cohesion: 0.38
Nodes (3): lcy_fill(), lcy_front_page(), lcy_page()

### Community 244 - "Mega_Menu"
Cohesion: 0.16
Nodes (5): Catalog_Menu, Mega_Menu, {closure#2}(), {closure#3}(), {closure#2}()

## Knowledge Gaps
- **51 isolated node(s):** `Purcell 82% High Dose Peptide Formula bottle (hero image)`, `Dewy Glow pink essence toner pads jar with tweezers`, `Cleansing category image (TOCOBO Coconut Clay Cleansing Foam tube)`, `SPF category image (TOCOBO Vita Airy Sun Primer SPF50+ tube)`, `Bifida Barrier Toner (CU Dr. Solution, skin barrier care)` (+46 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 917 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **201 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Assets` connect `Assets` to `Part`, `Elementor\Controls_Manager`, `LoveCosmetics\Widgets\Widget_Base`, `catalog/class-widget.php`, `Term_Swatch_Fields`, `Term_Query`, `catalog/class-widget.php`, `.__construct`, `Token_Output`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **What connects `Purcell 82% High Dose Peptide Formula bottle (hero image)`, `Dewy Glow pink essence toner pads jar with tweezers`, `Cleansing category image (TOCOBO Coconut Clay Cleansing Foam tube)` to the rest of the system?**
  _51 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Part` be split into smaller, more focused modules?**
  _Cohesion score 0.07102040816326531 - nodes in this community are weakly interconnected._
- **Why does `Header` connect `Header` to `LoveCosmetics\Widgets\Widget_Base`, `Order_Box`, `header/class-widget.php`, `Not_Found`, `Free_Shipping_Note`?**
  _High betweenness centrality (0.057) - this node is a cross-community bridge._
- **Should `JSON Page Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.061979648473635525 - nodes in this community are weakly interconnected._
- **Should `Account` be split into smaller, more focused modules?**
  _Cohesion score 0.06205673758865248 - nodes in this community are weakly interconnected._
- **Should `Article` be split into smaller, more focused modules?**
  _Cohesion score 0.053544494720965306 - nodes in this community are weakly interconnected._