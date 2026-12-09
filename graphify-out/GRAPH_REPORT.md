# Graph Report - lovecosmetics-widgets  (2026-12-08)

## Corpus Check
- 198 files · ~115,473 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 36 file(s) not represented in the graph (top: .css 34, (none) 1, .ini 1)

## Summary
- 1492 nodes · 2632 edges · 114 communities (39 shown, 75 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 93 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Widget_Base
- Catalog_Facets
- Catalog
- Cart
- Kit_Sync
- .__construct
- cli
- Account
- Breadcrumbs
- Hero
- Product_Tabs
- Card_Data
- LoveCosmetics Widgets
- .__construct
- Product_Main
- product-main/script.js
- Brands
- Deal
- .count
- init
- Product_Query
- LoveCosmetics\Widgets\Widget_Base
- Posts
- Promotions
- Features
- fetch.py
- catalog/script.js
- header/script.js
- cart/script.js
- Part
- countdown.js
- Autoloader
- product-reviews/script.js
- copy-code.js
- product-tabs/script.js
- card.js
- shot.sh
- wp.sh
- .handle
- import.php
- Context
- Track_Layout
- Router
- Header
- Settings_Page
- Not_Found
- Wishlist
- Footer
- Contacts
- Product_Collection
- Catalog_Request
- Wishlist
- Faq
- Shipping_Progress
- Article
- Totals
- wishlist.js
- table/class-widget.php
- Widget_Base
- contacts/script.js
- Catalog_Query
- Certificates
- Photo_Banners
- .ids
- .__construct
- Stats
- .all
- Settings
- account-wishlist.php
- Context
- Page_Head
- Checkout
- account/script.js
- footer/script.js
- sample-variations.php
- Page_Flags
- Плагин
- Settings_Page
- .count
- Callback_Note
- Shipping_Options
- Text
- Toc
- Cart_Count

## God Nodes (most connected - your core abstractions)
1. `Widget_Base` - 42 edges
2. `Catalog` - 37 edges
3. `Hero` - 28 edges
4. `Deal` - 25 edges
5. `Posts` - 23 edges
6. `Catalog_Request` - 23 edges
7. `Header` - 22 edges
8. `Brands` - 20 edges
9. `Categories` - 19 edges
10. `Footer` - 19 edges

## Surprising Connections (you probably didn't know these)
- `Плагин` --references--> `Article_Box`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-article-box.php
- `Плагин` --references--> `Article_Meta`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-article-meta.php
- `Плагин` --references--> `Reading_Time`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-reading-time.php
- `Плагин` --references--> `Toc`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-toc.php
- `Плагин` --references--> `Shipping_Options`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/checkout/class-shipping-options.php

## Import Cycles
- None detected.

## Communities (114 total, 75 thin omitted)

### Community 0 - "Widget_Base"
Cohesion: 0.14
Nodes (4): Icons, Term_Query, Search_Select_Control, Product_Context

### Community 5 - "Kit_Sync"
Cohesion: 0.08
Nodes (6): Kit_Sync, Settings_Page, Token_Css, Token_Output, Token_Sanitizer, Token_Schema

### Community 7 - ".__construct"
Cohesion: 0.12
Nodes (4): Page_Command, Page_Writer, Ref_Resolver, Spec_Compiler

### Community 8 - "cli"
Cohesion: 0.07
Nodes (33): depends_on, entrypoint, environment, image, profiles, user, volumes, environment (+25 more)

### Community 9 - "Account"
Cohesion: 0.06
Nodes (6): Dashboard, Hooks, Nav_Icons, Order_Status, Phone_Field, Account

### Community 11 - "Hero"
Cohesion: 0.09
Nodes (3): Chip, Hero, Split

### Community 12 - "Product_Tabs"
Cohesion: 0.10
Nodes (3): Description_Sections, Product_Specs, Product_Tabs

### Community 13 - "Card_Data"
Cohesion: 0.13
Nodes (4): Card_Data, {closure#1}(), Buy_Data, {closure#2}()

### Community 14 - "LoveCosmetics Widgets"
Cohesion: 0.18
Nodes (10): LoveCosmetics Widgets, Блог, Бренды, Доставка по сумме заказа, Запуск, Интеграции, которые подключаются на сайте, Сборка страниц из JSON, Страницы категорий и брендов (+2 more)

### Community 15 - ".__construct"
Cohesion: 0.12
Nodes (3): Payment_Rules, Tiered_Method, Tiers

### Community 16 - "Product_Main"
Cohesion: 0.06
Nodes (5): Gallery_View, Review_Form, Info_Cards, Product_Main, Product_Reviews

### Community 17 - "product-main/script.js"
Cohesion: 0.24
Nodes (19): applyVariation(), boot(), chooseOption(), chosenAttrs(), forgetJqData(), init(), initSticky(), isComplete() (+11 more)

### Community 18 - "Brands"
Cohesion: 0.07
Nodes (4): Brand_Fields, Brand_Profile, Brands, {closure#1}()

### Community 21 - "init"
Cohesion: 0.30
Nodes (13): hookElementor(), init(), atEnd(), atStart(), buildDots(), go(), maxScroll(), pages() (+5 more)

### Community 27 - "fetch.py"
Cohesion: 0.25
Nodes (3): all_pages(), get(), save()

### Community 28 - "catalog/script.js"
Cohesion: 0.39
Nodes (7): formUrl(), init(), initAll(), initDrawer(), initForms(), initMore(), submit()

### Community 29 - "header/script.js"
Cohesion: 0.50
Nodes (7): boot(), close(), init(), open(), setOpenerState(), toggleSearch(), trap()

### Community 30 - "cart/script.js"
Cohesion: 0.48
Nodes (5): scheduleUpdate(), send(), step(), submit(), swap()

### Community 31 - "Part"
Cohesion: 0.25
Nodes (4): {closure#1}(), Output, Part, Visibility

### Community 32 - "countdown.js"
Cohesion: 0.60
Nodes (3): hookElementor(), init(), initAll()

### Community 34 - "product-reviews/script.js"
Cohesion: 0.70
Nodes (4): boot(), init(), openForm(), showMore()

### Community 36 - "product-tabs/script.js"
Cohesion: 0.83
Nodes (3): boot(), init(), select()

### Community 37 - "card.js"
Cohesion: 0.83
Nodes (3): setDiscount(), setPrice(), setText()

### Community 45 - ".handle"
Cohesion: 0.10
Nodes (5): Contact_Controller, Contact_Mail, Contact_Validator, Form_Settings, Rate_Limit

### Community 46 - "import.php"
Cohesion: 0.24
Nodes (10): lc_image(), lc_import_attributes(), lc_import_products(), lc_import_terms(), lc_log(), lc_money(), lc_product_attributes(), lc_product_by_src() (+2 more)

### Community 49 - "Router"
Cohesion: 0.06
Nodes (6): Router, Settings_Page, Settings, Types, Page_Content, Not_Found

### Community 50 - "Header"
Cohesion: 0.14
Nodes (4): {closure#2}(), {closure#3}(), {closure#2}(), Header

### Community 54 - "Wishlist"
Cohesion: 0.09
Nodes (5): {closure#2}(), Search_Controller, Rest_Controller, Store, Wishlist

### Community 55 - "Footer"
Cohesion: 0.05
Nodes (4): Plugin, Subscribe_Controller, Subscription, Footer

### Community 56 - "Contacts"
Cohesion: 0.10
Nodes (3): Map_Embed, Social_Networks, Contacts

### Community 64 - "Article"
Cohesion: 0.08
Nodes (4): Article_Box, Article_Meta, Product_Card, Article

### Community 66 - "wishlist.js"
Cohesion: 0.36
Nodes (10): boot(), clean(), loadPage(), readLocal(), removeFromPage(), render(), save(), setPageState() (+2 more)

### Community 68 - "Widget_Base"
Cohesion: 0.12
Nodes (3): Assets, Widget_Base, Link_Target

### Community 70 - "contacts/script.js"
Cohesion: 0.44
Nodes (8): boot(), handleError(), init(), messages(), notice(), setError(), submit(), validate()

### Community 76 - ".ids"
Cohesion: 0.33
Nodes (3): Term_Context, {closure#1}(), {closure#2}()

### Community 88 - "account/script.js"
Cohesion: 0.83
Nodes (3): boot(), init(), select()

### Community 94 - "sample-variations.php"
Cohesion: 0.46
Nodes (6): {closure#1}(), lc_apply(), lc_candidates(), lc_make_variable(), lc_remember(), lc_revert()

### Community 96 - "Плагин"
Cohesion: 0.25
Nodes (4): Field_Groups, Виджеты (категория LoveCosmetics), Плагин, Структура

### Community 100 - ".count"
Cohesion: 0.22
Nodes (4): lc_delivery_add_method(), lc_delivery_apply(), lc_reviews_apply(), lc_reviews_revert()

## Knowledge Gaps
- **75 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Widget_Base` connect `Widget_Base` to `Widget_Base`, `.get_keywords`, `Cart`, `Text`, `Photo_Banners`, `Product_Tabs`, `Track_Layout`, `Product_Main`, `Deal`, `.count`, `Posts`, `Elementor\Group_Control_Typography`, `Features`, `Product_Collection`, `Promotions`?**
  _High betweenness centrality (0.083) - this node is a cross-community bridge._
- **Should `Widget_Base` be split into smaller, more focused modules?**
  _Cohesion score 0.1422924901185771 - nodes in this community are weakly interconnected._
- **Why does `Catalog` connect `Catalog` to `.render_toolbar`, `Catalog_Query`, `.ids`, `LoveCosmetics\Widgets\Widget_Base`, `Catalog_Request`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **Should `Catalog` be split into smaller, more focused modules?**
  _Cohesion score 0.13405797101449277 - nodes in this community are weakly interconnected._
- **Why does `Assets` connect `Widget_Base` to `Widget_Base`, `Elementor\Group_Control_Typography`, `.__construct`, `Kit_Sync`?**
  _High betweenness centrality (0.061) - this node is a cross-community bridge._
- **Should `Kit_Sync` be split into smaller, more focused modules?**
  _Cohesion score 0.0796221322537112 - nodes in this community are weakly interconnected._
- **Should `.__construct` be split into smaller, more focused modules?**
  _Cohesion score 0.12333333333333334 - nodes in this community are weakly interconnected._