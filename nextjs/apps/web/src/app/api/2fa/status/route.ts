import { NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number } | undefined);
  const userId = user?.id;
  if (!userId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const dbUser = await prisma.user.findUnique({
    where: { id: userId },
    select: { twoFactorEnabled: true, twoFactorSecret: true },
  });

  if (!dbUser) {
    return NextResponse.json({ error: "User not found" }, { status: 404 });
  }

  return NextResponse.json({
    enabled: dbUser.twoFactorEnabled === true,
    hasSecret: !!dbUser.twoFactorSecret,
  });
}
