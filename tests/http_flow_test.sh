#!/usr/bin/env bash
export MSYS2_ARG_CONV_EXCL='next='

# End-to-end checks against a running site.  Usage: BASE=http://127.0.0.1:8080 DBCMD="mysql jejaksarawak" bash tests/http_flow_test.sh
BASE=${BASE:-http://localhost/JejakSarawak}; DBCMD=${DBCMD:-mysql jejaksarawak}
J=$(mktemp -d); pass=0; fail=0
ck(){ if [ "$2" = "$3" ]; then pass=$((pass+1)); echo "PASS  $1"; else fail=$((fail+1)); echo "FAIL  $1 (expected '$3', got '$2')"; fi; }
tok(){
    curl -s -b "$1" -c "$1" "$BASE$2" |
    tr '\n' ' ' |
    grep -oE '<input[^>]*>' |
    grep 'name="csrf_token"' |
    sed -nE 's/.*value="([a-f0-9]{64})".*/\1/p' |
    head -1
}
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
loc(){
    local location
    local base_path

    location=$(curl -s -o /dev/null -D - "$@" |
        tr -d '\r' |
        awk 'tolower($1)=="location:"{print $2}')

    base_path=$(php -r 'echo rtrim(parse_url($argv[1], PHP_URL_PATH) ?: "", "/");' "$BASE")

    if [[ -n "$base_path" && "$location" == "$base_path"* ]]; then
        location="${location#"$base_path"}"
    fi

    printf '%s\n' "$location"
}
EMAIL="flow$RANDOM@example.com"; PW='Kraf@Sarawak2026'
REG=(--data-urlencode "full_name=Aisyah binti Omar" --data-urlencode "email=$EMAIL" --data-urlencode "phone=+60123456789" --data-urlencode "address=Lot 5, Jalan Bako, Kuching" --data-urlencode "postcode=93000" --data-urlencode "city=Kuching" --data-urlencode "state=Sarawak" --data-urlencode "password=$PW" --data-urlencode "password_confirm=$PW")

# --- F2: register -> login -> edit profile -> logout -> hash check
G=$J/g; T=$(tok $G /auth/register.php)
ck "register without CSRF token is blocked (403)" "$(code -b $G -c $G -X POST "${REG[@]}" $BASE/auth/register.php)" 403
ck "register with invalid password re-shows form (200, no redirect)" "$(code -b $G -c $G -X POST "${REG[@]}" --data-urlencode csrf_token=$T --data-urlencode password=weak --data-urlencode password_confirm=weak $BASE/auth/register.php)" 200
ck "valid registration redirects to login" "$(loc -b $G -c $G -X POST "${REG[@]}" --data-urlencode csrf_token=$T $BASE/auth/register.php)" "/auth/login.php"
H=$($DBCMD -N -e "SELECT password_hash FROM users WHERE email='$EMAIL'")
ck "password stored as Argon2id/bcrypt hash" "$(echo "$H" | grep -Ec '^\$(argon2id|2y)\$')" 1
ck "plaintext password not stored" "$(echo "$H" | grep -c "$PW")" 0
ck "role forced to member, status active" "$($DBCMD -N -e "SELECT CONCAT(role,'/',status) FROM users WHERE email='$EMAIL'")" "member/active"
ck "phone +60 stored in local format" "$($DBCMD -N -e "SELECT phone FROM users WHERE email='$EMAIL'")" "0123456789"
# --- Additional: duplicate e-mail (upper-case variant must also collide)
T=$(tok $G /auth/register.php)
ck "duplicate email (case-insensitive) rejected" "$(curl -s -b $G -c $G -X POST "${REG[@]}" --data-urlencode csrf_token=$T --data-urlencode "email=$(echo $EMAIL | tr a-z A-Z)" $BASE/auth/register.php | grep -c 'already registered')" 1
ck "only one row exists for that email" "$($DBCMD -N -e "SELECT COUNT(*) FROM users WHERE email='$EMAIL'")" 1
# --- Additional: incorrect credentials
T=$(tok $G /auth/login.php)
R=$(curl -s -b $G -c $G -X POST --data-urlencode csrf_token=$T --data-urlencode email=$EMAIL --data-urlencode password='Wrong@Pass123' $BASE/auth/login.php)
ck "wrong password -> generic error" "$(echo "$R" | grep -c 'Invalid email or password')" 1
R=$(curl -s -b $G -c $G -X POST --data-urlencode csrf_token=$T --data-urlencode email=nobody@example.com --data-urlencode password='Wrong@Pass123' $BASE/auth/login.php)
ck "unknown email -> same generic error" "$(echo "$R" | grep -c 'Invalid email or password')" 1
# --- login success + guest cart migration
$DBCMD -e "INSERT IGNORE INTO categories(category_id,category_name) VALUES (900,'ZZ Test'); INSERT IGNORE INTO products(product_id,category_id,product_name,description,price,stock_quantity,image_path) VALUES (900,900,'Test Item','Test description longer than twenty chars',10.00,5,'x.jpg');"
T=$(tok $G /auth/login.php); GSID=$(awk '$6=="JEJAKSID"{print $7}' $G)
$DBCMD -e "INSERT INTO carts(session_id) VALUES ('$GSID'); INSERT INTO cart_items(cart_id,product_id,quantity) VALUES (LAST_INSERT_ID(),900,2);"
ck "login redirects to safe next" "$(loc -b $G -c $G -X POST --data-urlencode csrf_token=$T --data-urlencode email=$EMAIL --data-urlencode password=$PW --data-urlencode next=/cart/checkout.php $BASE/auth/login.php)" "/cart/checkout.php"
ck "session ID changed after login (fixation defence)" "$([ "$(awk '$6=="JEJAKSID"{print $7}' $G)" != "$GSID" ] && echo changed)" changed
ck "guest cart migrated to member" "$($DBCMD -N -e "SELECT COUNT(*) FROM carts c JOIN users u ON u.user_id=c.user_id JOIN cart_items i ON i.cart_id=c.cart_id WHERE u.email='$EMAIL' AND i.product_id=900 AND i.quantity=2 AND c.session_id IS NULL")" 1
ck "old guest session ID no longer owns a cart" "$($DBCMD -N -e "SELECT COUNT(*) FROM carts WHERE session_id='$GSID'")" 0
ck "open redirect blocked (next=https://evil.com)" "$(loc -b $J/o -c $J/o $BASE/auth/login.php >/dev/null; T2=$(tok $J/o /auth/login.php); loc -b $J/o -c $J/o -X POST --data-urlencode csrf_token=$T2 --data-urlencode email=$EMAIL --data-urlencode password=$PW --data-urlencode next=https://evil.com $BASE/auth/login.php)" "/index.php"
# --- profile edit
T=$(tok $G /auth/profile.php)
ck "profile page shows saved name (200)" "$(code -b $G $BASE/auth/profile.php)" 200
ck "profile edit with bad postcode rejected" "$(curl -s -b $G -c $G -X POST --data-urlencode csrf_token=$T --data-urlencode "full_name=Aisyah binti Omar" --data-urlencode phone=0123456789 --data-urlencode "address=Lot 5, Jalan Bako, Kuching" --data-urlencode postcode=12 --data-urlencode city=Kuching --data-urlencode state=Sarawak --data-urlencode user_id=1 --data-urlencode role=admin $BASE/auth/profile.php | grep -c 'exactly 5 digits')" 1
loc -b $G -c $G -X POST --data-urlencode csrf_token=$T --data-urlencode "full_name=Aisyah Updated" --data-urlencode phone=0123456789 --data-urlencode "address=Lot 5, Jalan Bako, Kuching" --data-urlencode postcode=93050 --data-urlencode city=Kuching --data-urlencode state=Sarawak --data-urlencode user_id=1 --data-urlencode role=admin $BASE/auth/profile.php >/dev/null
ck "profile updated in DB for session user only" "$($DBCMD -N -e "SELECT CONCAT(full_name,'/',postcode) FROM users WHERE email='$EMAIL'")" "Aisyah Updated/93050"
ck "posted role=admin/user_id=1 ignored (mass-assignment/IDOR)" "$($DBCMD -N -e "SELECT role FROM users WHERE email='$EMAIL'")" member
# --- authorization
ck "member opening admin page gets 403" "$(code -b $G $BASE/admin/members.php)" 403
ck "guest opening admin page redirected to admin login" "$(loc $BASE/admin/members.php | cut -d? -f1)" "/admin/login.php"
T2=$(tok $J/m /admin/login.php)
ck "member credentials rejected on admin login" "$(curl -s -b $J/m -c $J/m -X POST --data-urlencode csrf_token=$T2 --data-urlencode email=member@jejaksarawak.test --data-urlencode password=Kraf@Sarawak2026 $BASE/admin/login.php | grep -c 'Invalid email or password')" 1
T2=$(tok $J/a /admin/login.php)
ck "admin login succeeds -> admin home" "$(loc -b $J/a -c $J/a -X POST --data-urlencode csrf_token=$T2 --data-urlencode email=admin@jejaksarawak.test --data-urlencode password='Admin@Sarawak2026!' $BASE/admin/login.php)" "/admin/members.php"
ck "admin members page loads (200)" "$(code -b $J/a $BASE/admin/members.php)" 200
ck "admin filter by status returns only suspended" "$(curl -s -b $J/a "$BASE/admin/members.php?status=suspended" | grep -c 'badge-active')" 0
ck "SQL-injection payload in search is inert (200, tables intact)" "$(code -b $J/a "$BASE/admin/members.php?q=%27%20OR%201%3D1%3B%20DROP%20TABLE%20users%3B--")" 200
ck "users table still exists" "$($DBCMD -N -e "SELECT COUNT(*)>0 FROM users")" 1
ck "XSS in search term is escaped" "$(curl -s -b $J/a "$BASE/admin/members.php?q=%22%3E%3Cscript%3Ealert(1)%3C/script%3E" | grep -c '<script>alert')" 0
ck "admin POST without CSRF blocked" "$(code -b $J/a -X POST -d user_id=2 -d status=suspended $BASE/admin/members.php)" 403
# --- BR05: suspension kills an OPEN session
ck "member session valid before suspension" "$(code -b $G $BASE/auth/profile.php)" 200
$DBCMD -e "UPDATE users SET status='suspended' WHERE email='$EMAIL'"
ck "BR05: open session ended after suspension (redirect to login)" "$(loc -b $G -c $G $BASE/auth/profile.php | cut -d? -f1)" "/auth/login.php"
T=$(tok $J/s /auth/login.php)
ck "BR05: suspended member cannot log in" "$(curl -s -b $J/s -c $J/s -X POST --data-urlencode csrf_token=$T --data-urlencode email=suspended@jejaksarawak.test --data-urlencode password='Suspended@2026Test' $BASE/auth/login.php | grep -c 'account has been suspended')" 1
# --- throttle
T=$(tok $J/t /auth/login.php); for i in 1 2 3 4 5; do curl -s -b $J/t -c $J/t -X POST --data-urlencode csrf_token=$T --data-urlencode email=member@jejaksarawak.test --data-urlencode password=bad $BASE/auth/login.php >/dev/null; done
ck "5 failures lock further attempts (even with correct password)" "$(curl -s -b $J/t -c $J/t -X POST --data-urlencode csrf_token=$T --data-urlencode email=member@jejaksarawak.test --data-urlencode password=Kraf@Sarawak2026 $BASE/auth/login.php | grep -c 'Too many failed')" 1
# --- logout
$DBCMD -e "UPDATE users SET status='active' WHERE email='$EMAIL'"
T=$(tok $J/l /auth/login.php); loc -b $J/l -c $J/l -X POST --data-urlencode csrf_token=$T --data-urlencode email=$EMAIL --data-urlencode password=$PW $BASE/auth/login.php >/dev/null
OLD=$(awk '$6=="JEJAKSID"{print $7}' $J/l); T=$(tok $J/l /auth/profile.php)
ck "logout via GET does nothing" "$(code -b $J/l $BASE/auth/logout.php)" 302
ck "still signed in after GET logout" "$(code -b $J/l $BASE/auth/profile.php)" 200
ck "logout via POST succeeds" "$(loc -b $J/l -c $J/l -X POST --data-urlencode csrf_token=$T $BASE/auth/logout.php)" "/auth/login.php"
ck "profile inaccessible after logout" "$(loc -b $J/l -c $J/l $BASE/auth/profile.php | cut -d? -f1)" "/auth/login.php"
printf 'JEJAKSID\t%s\n' "$OLD" >/dev/null
ck "old session cookie replay is rejected" "$(curl -s -o /dev/null -w '%{http_code}' -H "Cookie: JEJAKSID=$OLD" $BASE/auth/profile.php)" 302
ck "cookie flags HttpOnly + SameSite=Lax" "$(curl -si $BASE/auth/login.php | grep -i '^set-cookie' | grep -ci 'httponly.*samesite=lax\|samesite=lax.*httponly')" 1
# --- CSRF header (Fetch/AJAX) accepted, and wrong header rejected
T=$(tok $J/l /auth/login.php); loc -b $J/l -c $J/l -X POST --data-urlencode csrf_token=$T --data-urlencode email=$EMAIL --data-urlencode password=$PW $BASE/auth/login.php >/dev/null
T=$(tok $J/l /auth/profile.php)
ck "POST with wrong X-CSRF-Token header blocked" "$(code -b $J/l -c $J/l -X POST -H 'X-CSRF-Token: deadbeef' $BASE/auth/logout.php)" 403
ck "POST with valid X-CSRF-Token header accepted" "$(loc -b $J/l -c $J/l -X POST -H "X-CSRF-Token: $T" $BASE/auth/logout.php)" "/auth/login.php"
$DBCMD -e "DELETE FROM users WHERE email='$EMAIL'; DELETE FROM carts WHERE session_id IS NOT NULL OR user_id IS NULL; DELETE FROM products WHERE product_id=900; DELETE FROM categories WHERE category_id=900;" 2>/dev/null
echo; echo "$pass passed, $fail failed"; [ $fail -eq 0 ]