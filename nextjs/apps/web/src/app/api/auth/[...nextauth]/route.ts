import NextAuth, { NextAuthOptions } from "next-auth";
import Credentials from "next-auth/providers/credentials";
import bcrypt from "bcryptjs";
import { prisma } from "@/lib/prisma";

export const authOptions: NextAuthOptions = {
  providers: [
    Credentials({
      name: "Credentials",
      credentials: {
        phone: { label: "Phone", type: "text" },
        password: { label: "Password", type: "password" },
      },
      async authorize(credentials) {
        if (!credentials?.phone || !credentials?.password) return null;
        const user = await prisma.user.findFirst({
          where: { phone: credentials.phone as string },
          include: { tenant: true },
        });
        if (!user || !user.passwordHash) return null;
        const ok = await bcrypt.compare(credentials.password as string, user.passwordHash);
        if (!ok) return null;
        if (!user.isActive) return null;
        if (user.tenantId !== null && (!user.tenant || !user.tenant.isActive)) return null;

        await prisma.user.update({
          where: { id: user.id },
          data: { lastLoginAt: new Date() },
        });

        return {
          id: user.id.toString(),
          name: user.name,
          email: user.email ?? null,
          phone: user.phone,
          role: user.role,
          isActive: user.isActive as boolean,
          tenantId: user.tenantId ?? null,
          twoFactorEnabled: user.twoFactorEnabled === true,
          tenant: user.tenant
            ? {
                id: user.tenant.id,
                name: user.tenant.name,
                slug: user.tenant.slug,
                businessType: user.tenant.businessType,
                plan: user.tenant.plan,
                isActive: user.tenant.isActive,
                trialEndsAt: user.tenant.trialEndsAt,
                invoicePrefix: user.tenant.invoicePrefix,
              }
            : null,
        };
      },
    }),
  ],
  session: { strategy: "jwt" },
  pages: { signIn: "/login" },
  secret: process.env.NEXTAUTH_SECRET,
  callbacks: {
    async jwt({ token, user }) {
      if (user) {
        token.id = user.id;
        token.role = user.role;
        token.isActive = user.isActive;
        token.phone = user.phone;
        token.tenantId = user.tenantId;
        token.tenant = user.tenant;
        token.twoFactorEnabled = user.twoFactorEnabled === true;
      }
      return token;
    },
    async session({ session, token }) {
      session.user.id = Number(token.id);
      session.user.role = token.role;
      session.user.isActive = token.isActive;
      session.user.phone = token.phone;
      session.user.tenantId = token.tenantId;
      session.user.tenant = token.tenant;
      session.user.twoFactorEnabled = token.twoFactorEnabled === true;
      return session;
    },
  },
};

const handler = NextAuth(authOptions);

export { handler as GET, handler as POST };
