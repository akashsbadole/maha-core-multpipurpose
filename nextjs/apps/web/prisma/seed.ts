import { PrismaClient } from "@prisma/client";
import bcrypt from "bcryptjs";

const prisma = new PrismaClient();

async function main() {
  const tenant = await prisma.tenant.upsert({
    where: { slug: "demo-retail" },
    update: {},
    create: {
      name: "Demo Retail",
      slug: "demo-retail",
      businessType: "retail",
      phone: "919000000101",
      address: "Demo address",
      gstin: "27AAAAA0000A1Z5",
      plan: "trial",
      trialEndsAt: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000),
      isActive: true,
    },
  });

  const passwordHash = await bcrypt.hash("RetailOwner@123", 12);

  await prisma.user.upsert({
    where: { phone: "919000000101" },
    update: { passwordHash, tenantId: tenant.id },
    create: {
      tenantId: tenant.id,
      name: "Demo Retail Owner",
      phone: "919000000101",
      email: "demo-retail@example.com",
      passwordHash,
      role: "owner",
      isActive: true,
    },
  });

  const party = await prisma.party.findFirst({ where: { tenantId: tenant.id, name: "Walk-in Customer" } });
  if (!party) {
    await prisma.party.create({
      data: {
        tenantId: tenant.id,
        name: "Walk-in Customer",
        phone: "9999999999",
        openingBalancePaise: 0,
      },
    });
  }
}

main()
  .then(async () => {
    await prisma.$disconnect();
  })
  .catch(async (error) => {
    console.error(error);
    await prisma.$disconnect();
    process.exit(1);
  });