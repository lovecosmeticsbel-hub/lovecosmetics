"""Fetch a read-only snapshot of the live store via the public WooCommerce Store API."""
import json, sys, time, urllib.request, urllib.parse, pathlib

BASE = "https://lovecosmetics.by/wp-json/wc/store/v1"
OUT = pathlib.Path(sys.argv[1])
UA = {"User-Agent": "lc-local-dev/1.0"}

def get(path, **params):
    url = f"{BASE}/{path}?" + urllib.parse.urlencode(params)
    with urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=60) as r:
        return json.load(r), int(r.headers.get("X-WP-TotalPages") or 1)

def all_pages(path, **params):
    items, page, pages = [], 1, 1
    while page <= pages:
        chunk, pages = get(path, page=page, per_page=100, **params)
        items += chunk; page += 1; time.sleep(0.4)
    return items

def save(name, data):
    (OUT / f"{name}.json").write_text(json.dumps(data, ensure_ascii=False))
    print(name, len(data))

OUT.mkdir(parents=True, exist_ok=True)
save("categories", all_pages("products/categories"))
save("brands", all_pages("products/brands"))
attrs = get("products/attributes")[0]
for a in attrs:
    a["terms"] = all_pages(f"products/attributes/{a['id']}/terms")
save("attributes", attrs)

recent = get("products", per_page=100, page=1, orderby="date", order="desc")[0] + \
         get("products", per_page=100, page=2, orderby="date", order="desc")[0]
sale = get("products", per_page=40, on_sale="true")[0]
variable = get("products", per_page=30, type="variable")[0]
popular = get("products", per_page=40, orderby="popularity")[0]
oos = get("products", per_page=10, stock_status="outofstock")[0]
seen, products = set(), []
for p in recent + sale + variable + popular + oos:
    if p["id"] not in seen:
        seen.add(p["id"]); products.append(p)
save("products", products)

variations = {}
for p in products:
    for v in p.get("variations", []):
        variations[v["id"]] = get(f"products/{v['id']}")[0]; time.sleep(0.2)
save("variations", list(variations.values()))
