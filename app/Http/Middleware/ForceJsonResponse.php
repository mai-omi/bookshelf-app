<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJsonResponse
{
    /**
     * クライアントのAcceptヘッダーに関わらず、公開APIは常にJSONでレスポンスを返す。
     * これがないと、Acceptヘッダーにapplication/jsonを含まないリクエストでの
     * バリデーションエラー等が、Web画面向けの302リダイレクトになってしまう。
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
