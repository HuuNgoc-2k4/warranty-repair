<section id="bang-gia" aria-labelledby="rates-title">
    <h2 class="section-title" id="rates-title">Bảng giá dịch vụ</h2>
    <p class="mt-2 max-w-3xl text-neutral-300">So sánh chi phí tham khảo tại cửa hàng và tại nhà trước khi đặt lịch. Tất cả mức giá trong bảng được tính bằng đồng Việt Nam.</p>
    <div class="panel mt-6 p-0 sm:p-0">
        <div class="table-wrap" role="region" tabindex="0" aria-labelledby="rates-title">
            <table class="data-table min-w-[760px]" aria-labelledby="rates-title">
                <thead><tr>
                    <th scope="col">Dịch vụ</th>
                    <th scope="col" class="text-right">Giá tại cửa hàng</th>
                    <th scope="col" class="text-right">Giá tại nhà</th>
                    <th scope="col">Ghi chú</th>
                </tr></thead>
                <tbody>
                    @foreach ($rows as [$service, $shopPrice, $homePrice])
                        <tr>
                            <th scope="row" class="!bg-transparent !font-sans !text-sm !normal-case !tracking-normal !text-white">{{ $service }}</th>
                            @foreach ([$shopPrice, $homePrice] as $price)
                                <td class="whitespace-nowrap text-right font-semibold tabular-nums text-white">
                                    @if ($price === '—')
                                        <span class="text-xs font-normal text-neutral-400">Không áp dụng</span>
                                    @else
                                        {{ $price }} ₫
                                    @endif
                                </td>
                            @endforeach
                            @if ($loop->first)
                                <td class="w-1/4 align-top text-sm" rowspan="{{ count($rows) }}">
                                    <strong class="block text-white">Sau 18 giờ</strong>
                                    <p class="mb-4 mt-1 text-neutral-300">Phụ thu 100.000–200.000 ₫ tùy dịch vụ.</p>
                                    <strong class="block text-white">Khoảng cách di chuyển</strong>
                                    <p class="mb-4 mt-1 text-neutral-300">Dưới 10 km được miễn phí. Trên 10 km, phụ thu 50.000–250.000 ₫.</p>
                                    <strong class="block text-white">Bản quyền phần mềm</strong>
                                    <p class="mt-1 text-neutral-300">Phí cài đặt chưa bao gồm chi phí mua bản quyền.</p>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
