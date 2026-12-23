import "next-auth";
import "next-auth/jwt";

export interface TenantInfo {
  id: number;
  name: string;
  slug: string;
  businessType: string;
  plan: string;
  isActive: boolean;
  trialEndsAt: Date | null;
  invoicePrefix: string;
}

declare module "next-auth" {
  interface User {
    id: string;
    name: string;
    email: string | null;
    phone: string;
    role: string;
    isActive: boolean;
    tenantId: number | null;
    tenant: TenantInfo | null;
    twoFactorEnabled: boolean;
  }
  interface Session {
    user: {
      id: number;
      role: string;
      isActive: boolean;
      phone: string;
      tenantId: number | null;
      tenant: TenantInfo | null;
      twoFactorEnabled: boolean;
    } & DefaultSession["user"];
  }
}

declare module "next-auth/jwt" {
  interface JWT {
    id: string;
    role: string;
    isActive: boolean;
    phone: string;
    tenantId: number | null;
    tenant: TenantInfo | null;
    twoFactorEnabled: boolean;
  }
}
