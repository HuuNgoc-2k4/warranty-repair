#!/usr/bin/env bash
# Chạy các tình huống chính qua API thật (cần ./run-all.sh hoặc docker compose đang chạy và APP_SIMULATE=true ở Inventory).
# Cảnh báo: xóa sạch dữ liệu Repair và Inventory (migrate:fresh). Đặt DOCKER=1 nếu hệ thống đang chạy bằng docker compose, SKIP_RESET=1 để không xóa.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
RUN=$(date +%s)
reset_data

echo "1. Tra cứu bảo hành"
call GET "$WARRANTY/warranty/SN-LAP-001"; check "còn hạn" "$(jget data.valid)" true
call GET "$WARRANTY/warranty/SN-TAB-003"; check "hết hạn" "$(jget data.valid)" false
call GET "$WARRANTY/warranty/NOPE"; check "serial lạ 404" "$CODE" 404
call GET "$WARRANTY/warranty/SN-LAP-001" "" "X-Service-Key: sai"; check "sai key 401" "$CODE" 401

echo "2. Tạo phiếu thành công (chạm Warranty + Repair + Inventory)"
new_ticket "$RUN-a" SN-LAP-001 1; check "201" "$CODE" 201
check "RECEIVED" "$(jget data.status)" RECEIVED
check "còn bảo hành" "$(jget data.in_warranty)" true
T1=$(jget data.id)
check "tồn Màn hình 10 → 9" "$(available_of 1)" 9

echo "3. Gửi lại cùng Idempotency-Key"
new_ticket "$RUN-a" SN-LAP-001 1; check "200" "$CODE" 200
check "cùng phiếu" "$(jget data.id)" "$T1"
check "kho vẫn 9" "$(available_of 1)" 9
new_ticket "$RUN-a" SN-LAP-001 2; check "cùng key khác nội dung 409" "$CODE" 409

echo "4. Hết bảo hành vẫn nhận phiếu, serial lạ bị từ chối"
new_ticket "$RUN-b" SN-TAB-003 1; check "201" "$CODE" 201
check "in_warranty=false" "$(jget data.in_warranty)" false
T2=$(jget data.id)
new_ticket "$RUN-c" NOPE 1; check "serial lạ 422" "$CODE" 422

echo "5. Hết hàng → phiếu FAILED"
new_ticket "$RUN-d" SN-LAP-001 4; check "409" "$CODE" 409
call GET "$REPAIR/tickets?status=FAILED"; check "có 1 phiếu FAILED" "$(python3 -c 'import json,sys;print(len(json.loads(sys.argv[1])["data"]))' "$BODY")" 1

echo "6. Hủy phiếu trả linh kiện (Inventory dùng ở luồng thứ hai)"
call POST "$REPAIR/tickets/$T2/cancel" "{}"; check "CANCELLED" "$(jget data.status)" CANCELLED
check "kho được trả về 9" "$(available_of 1)" 9
call POST "$REPAIR/tickets/$T2/cancel" "{}"; check "hủy lại vẫn 200" "$CODE" 200
check "kho không cộng thêm" "$(available_of 1)" 9

echo "7. Vòng đời và điều kiện hủy"
call POST "$REPAIR/tickets/$T1/status" '{"status":"DONE"}'; check "nhảy cóc 422" "$CODE" 422
call POST "$REPAIR/tickets/$T1/status" '{"status":"REPAIRING"}'; check "REPAIRING" "$(jget data.status)" REPAIRING
call POST "$REPAIR/tickets/$T1/cancel" "{}"; check "đang sửa không hủy được 409" "$CODE" 409
call POST "$REPAIR/tickets/$T1/status" '{"status":"DONE"}'; check "DONE" "$(jget data.status)" DONE
call POST "$REPAIR/tickets/$T1/status" '{"status":"RETURNED"}'; check "RETURNED" "$(jget data.status)" RETURNED
call GET "$REPAIR/tickets/$T1"; check "có 5 dòng lịch sử" "$(python3 -c 'import json,sys;print(len(json.loads(sys.argv[1])["data"]["events"]))' "$BODY")" 5

echo "8. Inventory ghi xong nhưng timeout (commit-then-timeout): tra lại thay vì gửi lại"
BEFORE=$(available_of 2)
new_ticket "$RUN-e" SN-LAP-001 2 "X-Simulate: commit-then-timeout"; check "201" "$CODE" 201
check "RECEIVED" "$(jget data.status)" RECEIVED
check "chỉ trừ kho 1 lần" "$(available_of 2)" $((BEFORE - 1))

echo "9. Inventory chậm (slow) vượt timeout nhưng cuối cùng vẫn ghi"
BEFORE=$(available_of 2)
new_ticket "$RUN-f" SN-LAP-001 2 "X-Simulate: slow"; check "201" "$CODE" 201
check "RECEIVED" "$(jget data.status)" RECEIVED
check "chỉ trừ kho 1 lần" "$(available_of 2)" $((BEFORE - 1))

echo "10. Inventory lỗi hẳn (fail): phiếu FAILED, kho không đổi"
BEFORE=$(available_of 2)
new_ticket "$RUN-g" SN-LAP-001 2 "X-Simulate: fail"; check "503" "$CODE" 503
check "mã lỗi" "$(jget error_code)" inventory_unavailable
check "kho không đổi" "$(available_of 2)" "$BEFORE"

echo "11. Đối soát"
call POST "$REPAIR/tickets/reconcile" '{"older_than":0}'; check "200" "$CODE" 200
check "không còn PENDING" "$(jget data.pending)" 0

echo "12. Gateway: đăng nhập session, phân quyền theo vai trò và đi qua giao diện (không dùng trình duyệt)"
GATEWAY="${GATEWAY_URL:-http://127.0.0.1:8000}"
JAR=$(mktemp)
trap 'rm -f "$JAR"' EXIT
token() { curl -s -b "$JAR" -c "$JAR" "$GATEWAY$1" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1; }
status_of() { curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$@"; }
check "chưa đăng nhập bị chuyển hướng" "$(status_of "$GATEWAY/tickets")" 302
check "sai mật khẩu bị từ chối" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "_token=$(token /login)" -d 'email=staff1@gmail.com' -d 'password=sai' "$GATEWAY/login")" "$GATEWAY/login"
check "đăng nhập đúng" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "_token=$(token /login)" -d 'email=staff1@gmail.com' -d 'password=password' "$GATEWAY/login")" "$GATEWAY/tickets"
check "tổng quan 200" "$(status_of "$GATEWAY/dashboard")" 200
check "danh sách phiếu 200" "$(status_of "$GATEWAY/tickets")" 200
check "trang kho 200" "$(status_of "$GATEWAY/inventory")" 200
CREATE_TOKEN=$(token /tickets)
# Phiếu phải giao cho một kỹ thuật viên ngay khi tạo: lấy mã trong danh sách chọn của popup tạo phiếu
TECH_ID=$(curl -s -b "$JAR" -c "$JAR" "$GATEWAY/tickets" | sed -n 's/.*<option value="\([0-9][0-9]*\)"[^>]*>Kỹ thuật viên<.*/\1/p' | head -1)
IDEM_KEY="ui-$RUN"
SUBMIT=(-d "_token=$CREATE_TOKEN" -d "idempotency_key=$IDEM_KEY" -d "technician_id=$TECH_ID" -d 'serial=SN-LAP-001' -d 'customer=Tran Thi B' -d 'phone=0912345678' -d 'issue=Khong len nguon' -d 'part_id=2' -d 'qty=1')
LOCATION=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" "${SUBMIT[@]}" "$GATEWAY/tickets")
check "tạo phiếu qua UI chuyển tới trang chi tiết" "$(echo "$LOCATION" | grep -cE '/tickets/[0-9]+$')" 1
LOCATION2=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" "${SUBMIT[@]}" "$GATEWAY/tickets")
check "gửi lại form (cùng key) về cùng phiếu" "$LOCATION2" "$LOCATION"
check "trang chi tiết 200" "$(status_of "$LOCATION")" 200

# Phân quyền: mỗi vai trò dùng một phiên đăng nhập riêng
login_as() {
  local jar=$1 email=$2 tk
  tk=$(curl -s -b "$jar" -c "$jar" "$GATEWAY/login" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
  curl -s -o /dev/null -b "$jar" -c "$jar" -d "_token=$tk" -d "email=$email" -d 'password=password' "$GATEWAY/login"
}
code_with() { local jar=$1; shift; curl -s -o /dev/null -w '%{http_code}' -b "$jar" -c "$jar" "$@"; }
csrf_of() { curl -s -b "$1" -c "$1" "$GATEWAY$2" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1; }
TECH_JAR=$(mktemp); ADMIN_JAR=$(mktemp)
trap 'rm -f "$JAR" "$TECH_JAR" "$ADMIN_JAR"' EXIT
login_as "$TECH_JAR" technician1@gmail.com
login_as "$ADMIN_JAR" admin@gmail.com
check "kỹ thuật viên xem danh sách 200" "$(code_with "$TECH_JAR" "$GATEWAY/tickets")" 200
check "kỹ thuật viên xem được phiếu được giao (200)" "$(code_with "$TECH_JAR" "$LOCATION")" 200
check "kỹ thuật viên không xem được phiếu chưa giao cho mình (403)" "$(code_with "$TECH_JAR" "$GATEWAY/tickets/$T1")" 403
check "kỹ thuật viên không tạo phiếu (403)" "$(code_with "$TECH_JAR" -d "_token=$(csrf_of "$TECH_JAR" /tickets)" "$GATEWAY/tickets")" 403
check "kỹ thuật viên không hủy phiếu (403)" "$(code_with "$TECH_JAR" -d "_token=$(csrf_of "$TECH_JAR" /tickets)" "$GATEWAY/tickets/$T1/cancel")" 403
check "nhân viên tiếp nhận không đối soát (403)" "$(code_with "$JAR" -d "_token=$(csrf_of "$JAR" /tickets)" "$GATEWAY/tickets/reconcile")" 403
check "nhân viên tiếp nhận không đổi trạng thái (403)" "$(code_with "$JAR" -d "_token=$(csrf_of "$JAR" /tickets)" -d status=DONE "$GATEWAY/tickets/$T1/status")" 403
check "quản trị viên thấy popup tạo phiếu" "$(curl -s -b "$ADMIN_JAR" "$GATEWAY/tickets" | grep -c 'id="ticket-create"')" 1
check "quản trị viên đối soát được" "$(code_with "$ADMIN_JAR" -d "_token=$(csrf_of "$ADMIN_JAR" /tickets)" "$GATEWAY/tickets/reconcile")" 302

echo "13. Thông báo bất đồng bộ: outbox của Repair → notification-service (Telegram, không cấu hình bot thì trạng thái SKIPPED)"
relay_outbox
call GET "$NOTIFICATION/notifications?ticket_id=$T1"; check "200" "$CODE" 200
check "phiếu T1 có 4 thông báo (RECEIVED, REPAIRING, DONE, RETURNED)" "$(python3 -c 'import json,sys;print(len(json.loads(sys.argv[1])["data"]))' "$BODY")" 4
relay_outbox
call GET "$NOTIFICATION/notifications?ticket_id=$T1"; check "relay lại không sinh thông báo trùng" "$(python3 -c 'import json,sys;print(len(json.loads(sys.argv[1])["data"]))' "$BODY")" 4
call GET "$NOTIFICATION/notifications" "" "X-Service-Key: sai"; check "sai key 401" "$CODE" 401

finish
