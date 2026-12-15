# Graph Report - lovecosmetics-widgets  (2026-12-15)

## Corpus Check
- 219 files · ~130,683 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 36 file(s) not represented in the graph (top: .css 34, (none) 1, .ini 1)

## Summary
- 1681 nodes · 2907 edges · 141 communities (42 shown, 99 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 109 edges (avg confidence: 0.82)
- Token cost: 368,655 input · 0 output

## Graph Freshness
- Built from commit: `a0050df3`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Breadcrumbs
- Deal
- .svg
- Archive Page Router
- Site Parts System
- JSON Page Builder
- Account
- Blog Article Widgets
- README Project Docs
- Wishlist Feature
- Environment & WP-CLI Config
- Contacts Widget
- Product Tabs & Descriptions
- Shipping Tiers & Payment Rules
- Product_Reviews
- Checkout Context & Fields
- Catalog Widget
- Term_Query
- Posts
- Catalog Facets & Filters
- Catalog Request & Toolbar
- Brand_Profile
- Product Variation Script
- Product Collection Widget
- Not_Found
- Footer
- Product_Main
- Assets
- Brands
- Icons
- Promotions
- Categories Widget
- Product Importer
- Text
- Carousel Scroll JS
- Hero
- Product Query
- Track_Layout
- FAQ Widget & JSON-LD
- Phone_Field
- Photo Banners Widget
- Hooks
- Kit_Sync
- Fetch Script (Python)
- Wishlist JS
- .count
- Catalog Query
- deal/class-widget.php
- catalog-menu.php
- account-wishlist.php
- .fields
- .attach
- Contacts Form JS
- Catalog JS (Drawer/Forms)
- Account Context
- class-term-query.php
- Wishlist
- Certificates Widget
- Header Menu JS
- Sample Variations Import
- Plugin
- Widget_Base
- Cart JS
- Dashboard
- Info_Cards
- Nav_Icons
- 404 Settings Page
- Countdown JS
- Autoloader
- Settings_Page
- Page_Head
- Stats
- Table
- Product Reviews JS
- Product Card JS
- Copy Code JS
- product-brands.php
- home.php
- 404 Settings
- Account Tabs JS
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
- .__construct
- .sanitize_all
- Shop_Redirect
- category-tree.php
- Cart_Count
- import/gift-cards.php

## God Nodes (most connected - your core abstractions)
1. `Widget_Base` - 70 edges
2. `Catalog` - 37 edges
3. `Hero` - 31 edges
4. `Deal` - 25 edges
5. `Header` - 24 edges
6. `Posts` - 23 edges
7. `Catalog_Request` - 23 edges
8. `Catalog_Facets` - 20 edges
9. `Brands` - 20 edges
10. `Icons` - 20 edges

## Surprising Connections (you probably didn't know these)
- `Purcell 82% High Dose Peptide Formula bottle (hero image)` --semantically_similar_to--> `Pink lotion bottle with blank Korean-label (product mockup)`  [INFERRED] [semantically similar]
  tools/data/design-img/p-hero-purcell-peptide.webp → tools/data/design-img/p-milk-pink.webp
- `Dewy Glow pink essence toner pads jar with tweezers` --semantically_similar_to--> `Pink lotion bottle with blank Korean-label (product mockup)`  [INFERRED] [semantically similar]
  tools/data/design-img/p-pads-jar.webp → tools/data/design-img/p-milk-pink.webp
- `Hydration gift set in pink box (serum, cream, toner, sheet mask)` --semantically_similar_to--> `Cleansing Foam tube (soft pink, 120ml)`  [INFERRED] [semantically similar]
  tools/data/design-img/p-giftset.webp → tools/data/design-img/p-cleanser.webp
- `Natural actives story: rice powder and peach (botanical ingredients brand narrative)` --semantically_similar_to--> `Guaiazulene Serum (CU Dr. Solution, calming serum for sensitive skin)`  [INFERRED] [semantically similar]
  tools/data/design-img/l-ingredients.webp → tools/data/design-img/c-cat-syvorotki.webp
- `Dropper oil application step in daily routine` --semantically_similar_to--> `Wonder Hair Oil (Lador, 100 ml dropper bottle, professional salon care)`  [INFERRED] [semantically similar]
  tools/data/design-img/l-routine.webp → tools/data/design-img/c-cat-volosy.webp

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Checkout flow: shipping by total, payment restriction, phone validation, callback note** — readme_lc_checkout_widget, readme_order_total_shipping, readme_shipping_payment_restriction, readme_phone_field, readme_callback_note [EXTRACTED 1.00]
- **Site deploy pipeline: page build, demo cleanup, shop redirect** — readme_deploy, readme_page_builder, readme_cleanup_demo, readme_shop_redirect [EXTRACTED 1.00]
- **Lifestyle routine imagery (body, cleansing, routine, sheet mask)** — tools_data_design_img_l_body, tools_data_design_img_l_cleansing, tools_data_design_img_l_routine, tools_data_design_img_l_sheetmask [INFERRED 0.75]
- **Catalog category thumbnails (cream, makeup, mask, cleansing, SPF)** — tools_data_design_img_c_cat_kremy_cream_jar, tools_data_design_img_c_cat_makiyazh_lip_gloss_tubes, tools_data_design_img_c_cat_maski_gel_mask_tube, tools_data_design_img_c_cat_ochishhenie_cleansing_foam_tube, tools_data_design_img_c_cat_spf_sun_primer_tube [INFERRED 0.85]
- **Serum product images** — tools_data_design_img_p_serum_clear, tools_data_design_img_p_serum_pink, tools_data_design_img_p_serum_red [INFERRED 0.85]
- **Shop promo chip icons (deal, glow, korea)** — plugin_lovecosmetics_widgets_assets_img_chips_deal_hourglass_chip, plugin_lovecosmetics_widgets_assets_img_chips_glow_droplet_chip, plugin_lovecosmetics_widgets_assets_img_chips_korea_hibiscus_chip [INFERRED 0.85]

## Communities (141 total, 99 thin omitted)

### Community 1 - "Deal"
Cohesion: 0.07
Nodes (5): Card_Data, {closure#1}(), Chip, Buy_Data, Deal

### Community 2 - ".svg"
Cohesion: 0.05
Nodes (6): Shipping_Progress, Totals, Search_Target, Catalog_Menu, Cart, Header

### Community 3 - "Archive Page Router"
Cohesion: 0.06
Nodes (7): Product_Page, Router, Settings_Page, Settings, Types, Page_Content, Not_Found

### Community 4 - "Site Parts System"
Cohesion: 0.07
Nodes (10): Page_Flag, Page_Flags, Page_Widgets, {closure#1}(), Output, Part, Parts, Settings_Page (+2 more)

### Community 5 - "JSON Page Builder"
Cohesion: 0.06
Nodes (13): Page_Command, Page_Writer, Ref_Resolver, Spec_Compiler, lcd_build_pages(), lcd_id(), lcd_menu(), lcd_menu_item() (+5 more)

### Community 7 - "Blog Article Widgets"
Cohesion: 0.07
Nodes (5): Article_Box, Article_Meta, {closure#1}(), Toc, Article

### Community 8 - "README Project Docs"
Cohesion: 0.05
Nodes (35): Archive page templates (category, brand, product, blog), Blog module (Toc, Reading_Time, Article_Meta, Article_Box), Brand caption field and brand profiles import, Checkout\Callback_Note, Card filters lcw/card/wishlist_html and lcw/card/quick_view_html, Catalog snapshot import (tools/import), Stepped checkout layout (Context, Templates, Shipping_Options, Field_Groups), cleanup-demo.php (remove old theme demo content) (+27 more)

### Community 9 - "Wishlist Feature"
Cohesion: 0.09
Nodes (4): Product_Card, Rest_Controller, Store, {closure#2}()

### Community 10 - "Environment & WP-CLI Config"
Cohesion: 0.07
Nodes (33): depends_on, entrypoint, environment, image, profiles, user, volumes, environment (+25 more)

### Community 11 - "Contacts Widget"
Cohesion: 0.06
Nodes (7): Map_Embed, Social_Networks, Contact_Controller, Contact_Mail, Contact_Validator, Form_Settings, Contacts

### Community 13 - "Shipping Tiers & Payment Rules"
Cohesion: 0.10
Nodes (3): Payment_Rules, Tiered_Method, Tiers

### Community 15 - "Checkout Context & Fields"
Cohesion: 0.09
Nodes (4): Context, Field_Groups, Shipping_Options, Templates

### Community 17 - "Term_Query"
Cohesion: 0.17
Nodes (4): Term_Query, Gallery_View, Product_Context, Product_Specs

### Community 21 - "Brand_Profile"
Cohesion: 0.12
Nodes (5): Brand_Fields, Brand_Profile, lcc_demo_posts(), lcc_ids_by_slug(), lcc_restore_brands()

### Community 22 - "Product Variation Script"
Cohesion: 0.24
Nodes (19): applyVariation(), boot(), chooseOption(), chosenAttrs(), forgetJqData(), init(), initSticky(), isComplete() (+11 more)

### Community 25 - "Footer"
Cohesion: 0.06
Nodes (6): Rate_Limit, Subscribe_Controller, Subscription, {closure#2}(), Search_Controller, Footer

### Community 27 - "Assets"
Cohesion: 0.15
Nodes (4): Reading_Time, Assets, Woo_Skin, Wishlist

### Community 33 - "Product Importer"
Cohesion: 0.24
Nodes (10): lc_image(), lc_import_attributes(), lc_import_products(), lc_import_terms(), lc_log(), lc_money(), lc_product_attributes(), lc_product_by_src() (+2 more)

### Community 35 - "Carousel Scroll JS"
Cohesion: 0.30
Nodes (13): hookElementor(), init(), atEnd(), atStart(), buildDots(), go(), maxScroll(), pages() (+5 more)

### Community 38 - "Hero"
Cohesion: 0.05
Nodes (6): Link_Target, {closure#1}(), {closure#2}(), Features, Hero, Split

### Community 46 - "Fetch Script (Python)"
Cohesion: 0.25
Nodes (3): all_pages(), get(), save()

### Community 47 - "Wishlist JS"
Cohesion: 0.36
Nodes (10): boot(), clean(), loadPage(), readLocal(), removeFromPage(), render(), save(), setPageState() (+2 more)

### Community 48 - ".count"
Cohesion: 0.22
Nodes (5): lc_delivery_add_method(), lc_delivery_apply(), lc_reviews_apply(), lc_reviews_revert(), lc_revert()

### Community 50 - "deal/class-widget.php"
Cohesion: 0.17
Nodes (3): Search_Select_Control, {closure#2}(), {closure#3}()

### Community 51 - "catalog-menu.php"
Cohesion: 0.10
Nodes (4): Buy_Link, Category_Tree, {closure#1}(), {closure#2}()

### Community 55 - "Contacts Form JS"
Cohesion: 0.44
Nodes (8): boot(), handleError(), init(), messages(), notice(), setError(), submit(), validate()

### Community 58 - "Catalog JS (Drawer/Forms)"
Cohesion: 0.39
Nodes (7): formUrl(), init(), initAll(), initDrawer(), initForms(), initMore(), submit()

### Community 65 - "Header Menu JS"
Cohesion: 0.35
Nodes (11): boot(), close(), goBack(), goTo(), init(), open(), resetScreens(), setOpenerState() (+3 more)

### Community 67 - "Sample Variations Import"
Cohesion: 0.57
Nodes (5): {closure#1}(), lc_apply(), lc_candidates(), lc_make_variable(), lc_remember()

### Community 70 - "Cart JS"
Cohesion: 0.48
Nodes (5): scheduleUpdate(), send(), step(), submit(), swap()

### Community 78 - "Countdown JS"
Cohesion: 0.60
Nodes (3): hookElementor(), init(), initAll()

### Community 85 - "Product Reviews JS"
Cohesion: 0.70
Nodes (4): boot(), init(), openForm(), showMore()

### Community 87 - "Product Card JS"
Cohesion: 0.83
Nodes (3): setDiscount(), setPrice(), setText()

### Community 89 - "product-brands.php"
Cohesion: 0.24
Nodes (4): lcpb_brand_index(), lcpb_match(), lcpb_words(), {closure#4}()

### Community 92 - "Account Tabs JS"
Cohesion: 0.83
Nodes (3): boot(), init(), select()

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
Cohesion: 0.50
Nodes (6): {closure#1}(), lcct_apply(), lcct_fold(), lcct_products(), lcct_resolve(), lcct_term()

## Knowledge Gaps
- **51 isolated node(s):** `Purcell 82% High Dose Peptide Formula bottle (hero image)`, `Dewy Glow pink essence toner pads jar with tweezers`, `Cleansing category image (TOCOBO Coconut Clay Cleansing Foam tube)`, `SPF category image (TOCOBO Vita Airy Sun Primer SPF50+ tube)`, `Bifida Barrier Toner (CU Dr. Solution, skin barrier care)` (+46 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 509 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **99 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Widget_Base` connect `Widget_Base` to `Deal`, `.svg`, `Account`, `Blog Article Widgets`, `Contacts Widget`, `Product Tabs & Descriptions`, `Product_Reviews`, `Term_Query`, `Posts`, `Product Collection Widget`, `Not_Found`, `Footer`, `Product_Main`, `Assets`, `Brands`, `Icons`, `Promotions`, `Text`, `Elementor\Group_Control_Typography`, `.add_heading_controls`, `Hero`, `Track_Layout`, `FAQ Widget & JSON-LD`, `Photo Banners Widget`, `deal/class-widget.php`, `Account Context`, `Wishlist`, `Certificates Widget`, `Wishlist Widget`, `.get_keywords`, `Info_Cards`, `Stats`, `Table`, `Checkout`?**
  _High betweenness centrality (0.180) - this node is a cross-community bridge._
- **What connects `Purcell 82% High Dose Peptide Formula bottle (hero image)`, `Dewy Glow pink essence toner pads jar with tweezers`, `Cleansing category image (TOCOBO Coconut Clay Cleansing Foam tube)` to the rest of the system?**
  _51 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Deal` be split into smaller, more focused modules?**
  _Cohesion score 0.07130333138515488 - nodes in this community are weakly interconnected._
- **Why does `Assets` connect `Assets` to `Site Parts System`, `Plugin`, `Widget_Base`, `Elementor\Group_Control_Typography`, `Term_Query`, `deal/class-widget.php`, `catalog/class-widget.php`?**
  _High betweenness centrality (0.071) - this node is a cross-community bridge._
- **Should `.svg` be split into smaller, more focused modules?**
  _Cohesion score 0.05478750640040963 - nodes in this community are weakly interconnected._
- **Why does `Icons` connect `Icons` to `.svg`, `Wishlist Widget`, `Elementor\Group_Control_Typography`, `Contacts Widget`, `Nav_Icons`, `Checkout Context & Fields`, `Term_Query`, `deal/class-widget.php`, `account-wishlist.php`, `Assets`?**
  _High betweenness centrality (0.041) - this node is a cross-community bridge._
- **Should `Archive Page Router` be split into smaller, more focused modules?**
  _Cohesion score 0.05714285714285714 - nodes in this community are weakly interconnected._