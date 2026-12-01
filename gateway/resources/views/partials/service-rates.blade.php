<section class="service-prices" id="bang-gia">
    <h2 id="rates-title">Bảng giá dịch vụ</h2>
    <p>So sánh chi phí tham khảo tại cửa hàng và tại nhà trước khi đặt lịch. Tất cả mức giá trong bảng được tính bằng đồng Việt Nam.</p>
    <div class="rates-scroll" role="region" tabindex="0" aria-labelledby="rates-title">
        <table aria-labelledby="rates-title">
            <thead><tr>
                <th scope="col">Dịch vụ</th>
                <th scope="col">Giá tại cửa hàng</th>
                <th scope="col">Giá tại nhà</th>
                <th scope="col">Ghi chú</th>
            </tr></thead>
            <tbody>
                @foreach ($rows as [$service, $shopPrice, $homePrice])
                    <tr>
                        <th scope="row">{{ $service }}</th>
                        @foreach ([$shopPrice, $homePrice] as $price)
                            <td class="rate-value">
                                @if ($price === '—')
                                    <span class="rate-unavailable">Không áp dụng</span>
                                @else
                                    {{ $price }} ₫
                                @endif
                            </td>
                        @endforeach
                        @if ($loop->first)
                            <td class="rate-terms" rowspan="{{ count($rows) }}">
                                <strong>Sau 18 giờ</strong>
                                <p>Phụ thu 100.000–200.000 ₫ tùy dịch vụ.</p>
                                <strong>Khoảng cách di chuyển</strong>
                                <p>Dưới 10 km được miễn phí. Trên 10 km, phụ thu 50.000–250.000 ₫.</p>
                                <strong>Bản quyền phần mềm</strong>
                                <p>Phí cài đặt chưa bao gồm chi phí mua bản quyền.</p>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
