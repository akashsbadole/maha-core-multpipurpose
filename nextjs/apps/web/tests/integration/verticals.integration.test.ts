import assert from "node:assert";
import { test } from "node:test";
import bcrypt from "bcryptjs";
import { prisma } from "../../src/lib/prisma.ts";

const ts = Date.now();
const slug = `test-${ts}`;

async function hashPassword(password: string) {
  return bcrypt.hash(password, 12);
}

async function setupTenant() {
  const tenant = await prisma.tenant.create({
    data: {
      name: "Integration Test Tenant",
      slug,
      businessType: "retail",
      phone: "919000000000",
    },
  });
  const user = await prisma.user.create({
    data: {
      tenantId: tenant.id,
      name: "Test User",
      email: `test-${ts}@example.com`,
      phone: "919000000000",
      passwordHash: await hashPassword("password123"),
      role: "owner",
    },
  });
  return { tenant, user };
}

async function cleanup(tenantId: number) {
  await prisma.session.deleteMany({ where: { tenantId } });
  await prisma.user.deleteMany({ where: { tenantId } });
  await prisma.societyComplaint.deleteMany({ where: { tenantId } });
  await prisma.societyMaintenance.deleteMany({ where: { tenantId } });
  await prisma.societyMember.deleteMany({ where: { tenantId } });
  await prisma.drivingLesson.deleteMany({ where: { tenantId } });
  await prisma.drivingStudent.deleteMany({ where: { tenantId } });
  await prisma.brokerDeal.deleteMany({ where: { tenantId } });
  await prisma.brokerProperty.deleteMany({ where: { tenantId } });
  await prisma.brokerLead.deleteMany({ where: { tenantId } });
  await prisma.shoot.deleteMany({ where: { tenantId } });
  await prisma.photoClient.deleteMany({ where: { tenantId } });
  await prisma.material.deleteMany({ where: { tenantId } });
  await prisma.project.deleteMany({ where: { tenantId } });
  await prisma.trip.deleteMany({ where: { tenantId } });
  await prisma.driver.deleteMany({ where: { tenantId } });
  await prisma.vehicle.deleteMany({ where: { tenantId } });
  await prisma.milkRecord.deleteMany({ where: { tenantId } });
  await prisma.cattle.deleteMany({ where: { tenantId } });
  await prisma.harvest.deleteMany({ where: { tenantId } });
  await prisma.crop.deleteMany({ where: { tenantId } });
  await prisma.farm.deleteMany({ where: { tenantId } });
  await prisma.salonAppointment.deleteMany({ where: { tenantId } });
  await prisma.salonCustomer.deleteMany({ where: { tenantId } });
  await prisma.eventAttendee.deleteMany({ where: { tenantId } });
  await prisma.event.deleteMany({ where: { tenantId } });
  await prisma.tailorOrder.deleteMany({ where: { tenantId } });
  await prisma.tailorMeasurement.deleteMany({ where: { tenantId } });
  await prisma.tailorCustomer.deleteMany({ where: { tenantId } });
  await prisma.gymSubscription.deleteMany({ where: { tenantId } });
  await prisma.gymPlan.deleteMany({ where: { tenantId } });
  await prisma.gymMember.deleteMany({ where: { tenantId } });
  await prisma.enrollment.deleteMany({ where: { tenantId } });
  await prisma.course.deleteMany({ where: { tenantId } });
  await prisma.student.deleteMany({ where: { tenantId } });
  await prisma.reminder.deleteMany({ where: { tenantId } });
  await prisma.recurringInvoiceTemplate.deleteMany({ where: { tenantId } });
  await prisma.invoiceItem.deleteMany({ where: { invoice: { tenantId } } });
  await prisma.payment.deleteMany({ where: { tenantId } });
  await prisma.invoice.deleteMany({ where: { tenantId } });
  await prisma.invoiceSequence.deleteMany({ where: { tenantId } });
  await prisma.item.deleteMany({ where: { tenantId } });
  await prisma.party.deleteMany({ where: { tenantId } });
  await prisma.retailSaleItem.deleteMany({ where: { sale: { tenantId } } });
  await prisma.retailSale.deleteMany({ where: { tenantId } });
  await prisma.product.deleteMany({ where: { tenantId } });
  await prisma.clinicVisit.deleteMany({ where: { tenantId } });
  await prisma.clinicAppointment.deleteMany({ where: { tenantId } });
  await prisma.patient.deleteMany({ where: { tenantId } });
  await prisma.medicineBatch.deleteMany({ where: { tenantId } });
  await prisma.medicine.deleteMany({ where: { tenantId } });
  await prisma.supportTicket.deleteMany({ where: { tenantId } });
  await prisma.tenant.delete({ where: { id: tenantId } });
}

test("integration: full vertical data integrity across all modules", async () => {
  const { tenant, user } = await setupTenant();
  try {
    const party = await prisma.party.create({
      data: { tenantId: tenant.id, name: "Test Party", phone: "9199999999", gstin: "22AAAAA0000A1Z5" },
    });
    assert.ok(party.id, "party created");

    const item = await prisma.item.create({
      data: { tenantId: tenant.id, name: "Test Item", hsnSac: "1234", unit: "pcs", defaultRatePaise: 10000, defaultTaxRatePercent: 18 },
    });
    assert.ok(item.id, "item created");

    await prisma.invoiceSequence.create({
      data: { tenantId: tenant.id, financialYear: "2025-26", nextNumber: 1 },
    });
    const invoice = await prisma.invoice.create({
      data: {
        tenantId: tenant.id,
        partyId: party.id,
        documentType: "invoice",
        invoiceNumber: "INV-001",
        financialYear: "2025-26",
        sequenceNumber: 1,
        status: "issued",
        issueDate: new Date(),
        totalPaise: 11800,
        taxPaise: 1800,
        subtotalPaise: 10000,
      },
    });
    await prisma.invoiceItem.create({
      data: {
        invoiceId: invoice.id,
        description: "Test Item",
        quantity: 1,
        ratePaise: 10000,
        taxRateBps: 1800,
        taxablePaise: 10000,
        taxPaise: 1800,
        totalPaise: 11800,
      },
    });

    const fetched = await prisma.invoice.findUnique({
      where: { id: invoice.id },
      include: { party: true, items: true, payments: true },
    });
    assert.strictEqual(fetched?.party.name, "Test Party");
    assert.strictEqual(fetched?.items.length, 1);

    const ticket = await prisma.supportTicket.create({
      data: { tenantId: tenant.id, subject: "Test ticket", body: "hello", status: "open", priority: "normal" },
    });
    await prisma.supportReply.create({
      data: { ticketId: ticket.id, body: "reply" },
    });
    const t2 = await prisma.supportTicket.findUnique({ where: { id: ticket.id }, include: { replies: true } });
    assert.strictEqual(t2?.replies.length, 1);

    const med = await prisma.medicine.create({
      data: { tenantId: tenant.id, name: "Paracetamol", hsnSac: "3004", minStock: 10 },
    });
    await prisma.medicineBatch.create({
      data: { tenantId: tenant.id, medicineId: med.id, batchNumber: "B1", expiryDate: new Date("2027-01-01"), quantity: 100, ratePaise: 500 },
    });

    const patient = await prisma.patient.create({ data: { tenantId: tenant.id, name: "Patient A", age: 30, gender: "M", phone: "919876543210" } });
    const appt = await prisma.clinicAppointment.create({
      data: { tenantId: tenant.id, patientId: patient.id, tokenNumber: 1, status: "scheduled", appointmentDate: new Date() },
    });
    await prisma.clinicVisit.create({ data: { tenantId: tenant.id, patientId: patient.id, appointmentId: appt.id, diagnosis: "Fever", feePaise: 50000 } });

    const product = await prisma.product.create({ data: { tenantId: tenant.id, name: "Soap", unit: "pcs", stockQty: 50, minStock: 5 } });
    const sale = await prisma.retailSale.create({
      data: { tenantId: tenant.id, partyId: party.id, invoiceNumber: "RS-1", financialYear: "2025-26", sequenceNumber: 1, status: "issued", totalPaise: 10000 },
    });
    await prisma.retailSaleItem.create({ data: { saleId: sale.id, productId: product.id, description: "Soap", quantity: 2, ratePaise: 5000, totalPaise: 10000 } });

    const tmpl = await prisma.recurringInvoiceTemplate.create({
      data: { tenantId: tenant.id, partyId: party.id, frequency: "monthly", dayOfMonth: 1, nextDueAt: new Date(), isActive: true },
    });
    await prisma.recurringInvoiceLine.create({ data: { templateId: tmpl.id, description: "Sub", quantity: 1, ratePaise: 5000, taxRatePercent: 0, taxablePaise: 5000, taxPaise: 0, totalPaise: 5000 } });
    await prisma.reminder.create({
      data: { tenantId: tenant.id, partyId: party.id, invoiceId: invoice.id, channel: "whatsapp", subject: "Due", body: "pay", scheduledAt: new Date() },
    });

    const student = await prisma.student.create({ data: { tenantId: tenant.id, name: "S1", phone: "919111111111" } });
    const course = await prisma.course.create({ data: { tenantId: tenant.id, name: "Math", feePaise: 500000, durationMonths: 3 } });
    await prisma.enrollment.create({ data: { tenantId: tenant.id, studentId: student.id, courseId: course.id, status: "active" } });

    const member = await prisma.gymMember.create({ data: { tenantId: tenant.id, name: "G1", phone: "919222222222" } });
    const plan = await prisma.gymPlan.create({ data: { tenantId: tenant.id, name: "Monthly", pricePaise: 200000, durationMonths: 1 } });
    await prisma.gymSubscription.create({ data: { tenantId: tenant.id, memberId: member.id, planId: plan.id, startDate: new Date(), endDate: new Date(Date.now() + 86400000 * 30), status: "active" } });

    const tcust = await prisma.tailorCustomer.create({ data: { tenantId: tenant.id, name: "Tailor C", phone: "919333333333" } });
    await prisma.tailorMeasurement.create({ data: { tenantId: tenant.id, customerId: tcust.id, label: "Chest", value: "40" } });
    await prisma.tailorOrder.create({ data: { tenantId: tenant.id, customerId: tcust.id, description: "Suit", status: "pending", totalPaise: 500000 } });

    const ev = await prisma.event.create({ data: { tenantId: tenant.id, title: "Launch", date: new Date(), location: "Hall" } });
    await prisma.eventAttendee.create({ data: { tenantId: tenant.id, eventId: ev.id, name: "Attendee 1", phone: "919444444444" } });

    const sc = await prisma.salonCustomer.create({ data: { tenantId: tenant.id, name: "Salon C", phone: "919555555555" } });
    await prisma.salonAppointment.create({
      data: { tenantId: tenant.id, customerId: sc.id, service: "Haircut", startAt: new Date(), endAt: new Date(Date.now() + 3600000), status: "scheduled" },
    });

    const farm = await prisma.farm.create({ data: { tenantId: tenant.id, name: "Farm 1", location: "Village" } });
    const crop = await prisma.crop.create({ data: { tenantId: tenant.id, farmId: farm.id, name: "Wheat", area: "5 acres" } });
    await prisma.harvest.create({ data: { tenantId: tenant.id, cropId: crop.id, quantity: 10, unit: "quintals", harvestedAt: new Date() } });

    const cattle = await prisma.cattle.create({ data: { tenantId: tenant.id, tag: "C001", breed: "Jersey" } });
    await prisma.milkRecord.create({ data: { tenantId: tenant.id, cattleId: cattle.id, quantityMl: 5000, recordedAt: new Date() } });

    const vehicle = await prisma.vehicle.create({ data: { tenantId: tenant.id, number: "MH12AB1234", type: "Truck" } });
    const driver = await prisma.driver.create({ data: { tenantId: tenant.id, name: "Driver 1", phone: "919666666666" } });
    await prisma.trip.create({ data: { tenantId: tenant.id, vehicleId: vehicle.id, driverId: driver.id, status: "planned" } });

    const project = await prisma.project.create({ data: { tenantId: tenant.id, name: "Building A", status: "planned", totalPaise: 10000000 } });
    await prisma.material.create({ data: { tenantId: tenant.id, projectId: project.id, name: "Cement", quantity: 100, ratePaise: 40000 } });

    const pc = await prisma.photoClient.create({ data: { tenantId: tenant.id, name: "Photo C", phone: "919777777777" } });
    await prisma.shoot.create({ data: { tenantId: tenant.id, clientId: pc.id, eventDate: new Date(), status: "booked" } });

    const lead = await prisma.brokerLead.create({ data: { tenantId: tenant.id, name: "Lead 1", phone: "919888888888", status: "new" } });
    const prop = await prisma.brokerProperty.create({ data: { tenantId: tenant.id, title: "Flat 2BHK", pricePaise: 500000000 } });
    await prisma.brokerDeal.create({ data: { tenantId: tenant.id, leadId: lead.id, propertyId: prop.id, status: "open" } });

    const ds = await prisma.drivingStudent.create({ data: { tenantId: tenant.id, name: "DS 1", phone: "919999999999", licenseNo: "L1" } });
    await prisma.drivingLesson.create({ data: { tenantId: tenant.id, studentId: ds.id, scheduledAt: new Date(), status: "scheduled" } });

    const sm = await prisma.societyMember.create({ data: { tenantId: tenant.id, name: "Soc 1", flatNo: "A101", phone: "919000000001" } });
    await prisma.societyMaintenance.create({ data: { tenantId: tenant.id, memberId: sm.id, amountPaise: 500000, month: "Jan-2026", status: "pending" } });
    await prisma.societyComplaint.create({ data: { tenantId: tenant.id, memberId: sm.id, subject: "Leak", status: "open" } });

    const parties = await prisma.party.findMany({ where: { tenantId: tenant.id } });
    assert.strictEqual(parties.length, 1);

    const u = await prisma.user.findUnique({ where: { id: user.id }, include: { tenant: true } });
    assert.strictEqual(u?.tenantId, tenant.id);
    assert.strictEqual(u?.tenant?.slug, slug);
  } finally {
    await cleanup(tenant.id);
  }
});
