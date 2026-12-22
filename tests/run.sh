#!/usr/bin/env bash
# Checks the description Simple Meta Tags takes from a page's own words.
# Usage: bash tests/run.sh <base-url>
U="$1"; pass=0; fail=0
curl -s -o /dev/null -m 120 "$U/"   # Playground redirects a new site's very first request

# describe <content, escaped for JSON> -> the description printed for a page with that content
describe(){
  local id
  id=$(curl -s -m 60 -X POST -H 'Content-Type: application/json' -d "{\"content\":\"$1\"}" "$U/?rest_route=/test/v1/page" | grep -o '"id":[0-9]*' | cut -d: -f2)
  curl -s -L -m 60 "$U/?page_id=$id" | grep -o '<meta name="description" content="[^"]*"' | sed 's/.*content="//; s/"$//'
}
check(){
  local got; got=$(describe "$2")
  if [ "$got" = "$3" ]; then pass=$((pass+1)); echo "PASS  $1"; else fail=$((fail+1)); echo "FAIL  $1   [wanted '$3', got '$got']"; fi
}

check "words between shortcode tags are kept" '[test_row][test_col]We bake fresh bread daily.[/test_col][/test_row]' "We bake fresh bread daily."
check "two columns do not run together" '[test_col]Fresh bread[/test_col][test_col]and cakes.[/test_col]' "Fresh bread and cakes."
check "a tag with settings goes, punctuation stays put" 'Visit [test_link url=/shop title=\"Our shop\"]our shop[/test_link].' "Visit our shop."
check "a tag on its own goes" '[test_icon name=clock /] Open until six.' "Open until six."
check "an embedded address is left out" '[embed]https://example.org/video[/embed] Welcome to the shop.' "Welcome to the shop."
check "a page of tags only uses the tagline" '[test_icon]' "The site tagline"

echo "passed: $pass   failed: $fail"
[ "$fail" -eq 0 ]
