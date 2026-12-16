<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestId
{
    public const HEADER = 'X-Request-Id';

    protected const VALID_PATTERN = '/^[A-Za-z0-9._-]{8,64}$/';

    /**
     * Gắn mã truy vết cho request: dùng lại X-Request-Id hợp lệ từ phía gọi (để một thao tác đi qua nhiều dịch vụ cùng một mã), không có thì tự sinh.
     * Mã nằm trong Context nên tự xuất hiện ở mọi dòng log và được chuyển tiếp ở các lời gọi dịch vụ khác.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header(self::HEADER);
        $id = preg_match(self::VALID_PATTERN, $incoming) ? $incoming : (string) Str::uuid();
        Context::add('request_id', $id);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }
}
