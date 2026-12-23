import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";
import { getToken } from "next-auth/jwt";

const TWO_FA_COOKIE = "maha_2fa_verified";

interface JwtToken {
  twoFactorEnabled?: boolean;
}

export async function middleware(request: NextRequest) {
  const { pathname } = request.nextUrl;

  if (
    pathname.startsWith("/api/auth") ||
    pathname === "/login" ||
    pathname === "/verify-2fa" ||
    pathname.startsWith("/_next") ||
    pathname === "/" ||
    pathname.startsWith("/2fa")
  ) {
    return NextResponse.next();
  }

  const token = (await getToken({ req: request, secret: process.env.NEXTAUTH_SECRET })) as JwtToken | null;
  if (!token) {
    return NextResponse.redirect(new URL("/login", request.url));
  }

  const twoFactorEnabled = token.twoFactorEnabled === true;
  const twoFaVerified = request.cookies.get(TWO_FA_COOKIE)?.value === "1";

  if (twoFactorEnabled && !twoFaVerified) {
    const url = new URL("/verify-2fa", request.url);
    url.searchParams.set("callbackUrl", pathname);
    return NextResponse.redirect(url);
  }

  return NextResponse.next();
}

export const config = {
  matcher: ["/((?!api/auth|_next|login|verify-2fa|2fa|.*\\..*|favicon.ico).*)"],
};
