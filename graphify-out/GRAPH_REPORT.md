# Graph Report - lovecosmetics-widgets  (2026-12-09)

## Corpus Check
- 206 files · ~122,862 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 36 file(s) not represented in the graph (top: .css 34, (none) 1, .ini 1)

## Summary
- 1538 nodes · 2698 edges · 120 communities (35 shown, 85 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 94 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `428a3f70`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Widget_Base
- Catalog_Facets
- Catalog
- Elementor\Controls_Manager
- Cart
- Kit_Sync
- .resolve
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
- Subscribe_Controller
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
- Header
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
- Icons
- Settings
- Context
- Page_Head
- Checkout
- account/script.js
- footer/script.js
- sample-variations.php
- Page_Flags
- Плагин
- Plugin
- sample-delivery.php
- Callback_Note
- Shipping_Options
- Text
- Toc
- Cart_Count
- Info_Cards
- LoveCosmetics\Widgets\Components\Page_Widgets
- Rate_Note
- deploy.sh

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
- `Плагин` --references--> `Product_Page`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/archive-pages/class-product-page.php
- `Плагин` --references--> `Track_Layout`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/components/class-track-layout.php
- `Плагин` --references--> `Article_Box`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-article-box.php
- `Плагин` --references--> `Article_Meta`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-article-meta.php
- `Плагин` --references--> `Reading_Time`  [INFERRED]
  README.md → plugin/lovecosmetics-widgets/includes/blog/class-reading-time.php

## Import Cycles
- None detected.

## Communities (120 total, 85 thin omitted)

### Community 0 - "Widget_Base"
Cohesion: 0.12
Nodes (3): Term_Query, Search_Select_Control, Product_Context

### Community 1 - "Catalog_Facets"
Cohesion: 0.14
Nodes (4): Catalog_Facets, Filters_View, lc_reviews_apply(), lc_reviews_revert()

### Community 5 - "Kit_Sync"
Cohesion: 0.08
Nodes (6): Kit_Sync, Settings_Page, Token_Css, Token_Output, Token_Sanitizer, Token_Schema

### Community 7 - ".__construct"
Cohesion: 0.07
Nodes (14): Page_Command, Page_Writer, Ref_Resolver, Spec_Compiler, lcd_build_pages(), lcd_hide_demo_pages(), lcd_id(), lcd_menu() (+6 more)

### Community 8 - "cli"
Cohesion: 0.07
Nodes (33): depends_on, entrypoint, environment, image, profiles, user, volumes, environment (+25 more)

### Community 9 - "Account"
Cohesion: 0.06
Nodes (6): Dashboard, Hooks, Nav_Icons, Order_Status, Phone_Field, Account

### Community 12 - "Product_Tabs"
Cohesion: 0.10
Nodes (3): Description_Sections, Product_Specs, Product_Tabs

### Community 13 - "Card_Data"
Cohesion: 0.12
Nodes (4): Card_Data, {closure#1}(), Buy_Data, {closure#2}()

### Community 14 - "LoveCosmetics Widgets"
Cohesion: 0.15
Nodes (12): LoveCosmetics Widgets, Блог, Бренды, Доставка по сумме заказа, Запуск, Интеграции, которые подключаются на сайте, Перенос на сайт (хостинг), Сборка страниц из JSON (+4 more)

### Community 15 - ".__construct"
Cohesion: 0.12
Nodes (3): Payment_Rules, Tiered_Method, Tiers

### Community 16 - "Product_Main"
Cohesion: 0.07
Nodes (4): Gallery_View, Review_Form, Product_Main, Product_Reviews

### Community 17 - "product-main/script.js"
Cohesion: 0.24
Nodes (19): applyVariation(), boot(), chooseOption(), chosenAttrs(), forgetJqData(), init(), initSticky(), isComplete() (+11 more)

### Community 18 - "Brands"
Cohesion: 0.08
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
Cohesion: 0.12
Nodes (7): {closure#1}(), Output, Part, Parts, Settings_Page, Settings, Visibility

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

### Community 45 - "Subscribe_Controller"
Cohesion: 0.08
Nodes (5): Rate_Limit, Subscribe_Controller, Subscription, {closure#2}(), Search_Controller

### Community 46 - "import.php"
Cohesion: 0.24
Nodes (10): lc_image(), lc_import_attributes(), lc_import_products(), lc_import_terms(), lc_log(), lc_money(), lc_product_attributes(), lc_product_by_src() (+2 more)

### Community 49 - "Router"
Cohesion: 0.05
Nodes (7): Product_Page, Router, Settings_Page, Settings, Types, Page_Content, Not_Found

### Community 50 - "Header"
Cohesion: 0.22
Nodes (3): {closure#2}(), {closure#3}(), {closure#2}()

### Community 54 - "Wishlist"
Cohesion: 0.14
Nodes (3): Rest_Controller, Store, Wishlist

### Community 56 - "Contacts"
Cohesion: 0.05
Nodes (7): Map_Embed, Social_Networks, Contact_Controller, Contact_Mail, Contact_Validator, Form_Settings, Contacts

### Community 64 - "Article"
Cohesion: 0.08
Nodes (4): Article_Box, Article_Meta, Product_Card, Article

### Community 66 - "wishlist.js"
Cohesion: 0.36
Nodes (10): boot(), clean(), loadPage(), readLocal(), removeFromPage(), render(), save(), setPageState() (+2 more)

### Community 70 - "contacts/script.js"
Cohesion: 0.44
Nodes (8): boot(), handleError(), init(), messages(), notice(), setError(), submit(), validate()

### Community 88 - "account/script.js"
Cohesion: 0.83
Nodes (3): boot(), init(), select()

### Community 94 - "sample-variations.php"
Cohesion: 0.46
Nodes (6): {closure#1}(), lc_apply(), lc_candidates(), lc_make_variable(), lc_remember(), lc_revert()

### Community 96 - "Плагин"
Cohesion: 0.25
Nodes (4): Field_Groups, Виджеты (категория LoveCosmetics), Плагин, Структура

## Knowledge Gaps
- **85 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Widget_Base` connect `Widget_Base` to `Widget_Base`, `Elementor\Controls_Manager`, `Cart`, `Text`, `Photo_Banners`, `Product_Tabs`, `Icons`, `Track_Layout`, `Product_Main`, `Deal`, `.count`, `Posts`, `Promotions`, `Features`, `Product_Collection`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **Should `Widget_Base` be split into smaller, more focused modules?**
  _Cohesion score 0.11904761904761904 - nodes in this community are weakly interconnected._
- **Why does `Assets` connect `Widget_Base` to `Widget_Base`, `Elementor\Controls_Manager`, `Kit_Sync`, `.__construct`, `Icons`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Should `Catalog_Facets` be split into smaller, more focused modules?**
  _Cohesion score 0.13538461538461538 - nodes in this community are weakly interconnected._
- **Should `Catalog` be split into smaller, more focused modules?**
  _Cohesion score 0.10952380952380952 - nodes in this community are weakly interconnected._
- **Should `Kit_Sync` be split into smaller, more focused modules?**
  _Cohesion score 0.08250355618776671 - nodes in this community are weakly interconnected._
- **Should `.__construct` be split into smaller, more focused modules?**
  _Cohesion score 0.06666666666666667 - nodes in this community are weakly interconnected._