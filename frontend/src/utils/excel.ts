/**
 * Export data ke file Excel (.xlsx) menggunakan SheetJS (xlsx).
 * Jalankan: npm install xlsx
 */

interface ExcelColumn {
  key: string
  header: string
  width?: number
}

export async function exportToExcel(
  data: Record<string, unknown>[],
  columns: ExcelColumn[],
  filename: string
): Promise<void> {
  // Dynamic import agar tidak block initial load
  const XLSX = await import('xlsx')

  // Build rows: header + data
  const header = columns.map(c => c.header)
  const rows   = data.map(row => columns.map(c => row[c.key] ?? ''))

  const ws = XLSX.utils.aoa_to_sheet([header, ...rows])

  // Set column widths
  ws['!cols'] = columns.map(c => ({ wch: c.width ?? 18 }))

  const wb = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(wb, ws, 'Data')

  XLSX.writeFile(wb, `${filename}.xlsx`)
}

/**
 * Export laporan transaksi dengan HPP dan laba
 */
export async function exportOrdersReport(
  orders: Array<{
    invoice_number: string
    created_at: string
    user?: { name: string }
    payment_method: string
    total_amount: number
    discount_amount?: number
    items?: Array<{
      product_name: string
      quantity: number
      unit_price: number
      cost_price: number
      subtotal: number
    }>
  }>,
  filename = 'laporan-transaksi'
): Promise<void> {
  const XLSX = await import('xlsx')

  // Sheet 1: Ringkasan per transaksi
  const summaryHeader = [
    'No. Invoice', 'Tanggal', 'Kasir', 'Metode', 'Total Penjualan',
    'Diskon', 'Net Penjualan', 'Total HPP', 'Laba Kotor',
  ]

  const summaryRows = orders.map(o => {
    const hpp = o.items?.reduce((s, i) => s + i.cost_price * i.quantity, 0) ?? 0
    const net = o.total_amount
    const laba = net - hpp
    return [
      o.invoice_number,
      new Date(o.created_at).toLocaleDateString('id-ID', { dateStyle: 'medium' }),
      o.user?.name ?? '-',
      ({ cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer' } as Record<string, string>)[o.payment_method] ?? o.payment_method,
      o.total_amount,
      o.discount_amount ?? 0,
      net,
      hpp,
      laba,
    ]
  })

  const ws1 = XLSX.utils.aoa_to_sheet([summaryHeader, ...summaryRows])
  ws1['!cols'] = [20,18,18,12,18,12,18,14,14].map(w => ({ wch: w }))

  // Sheet 2: Detail item per transaksi
  const detailHeader = [
    'No. Invoice', 'Produk', 'Qty', 'Harga Jual', 'HPP/unit', 'Subtotal Jual', 'Total HPP', 'Laba Item',
  ]

  const detailRows: unknown[][] = []
  for (const o of orders) {
    for (const item of o.items ?? []) {
      detailRows.push([
        o.invoice_number,
        item.product_name,
        item.quantity,
        item.unit_price,
        item.cost_price,
        item.subtotal,
        item.cost_price * item.quantity,
        (item.unit_price - item.cost_price) * item.quantity,
      ])
    }
  }

  const ws2 = XLSX.utils.aoa_to_sheet([detailHeader, ...detailRows])
  ws2['!cols'] = [20,24,8,14,12,14,12,14].map(w => ({ wch: w }))

  const wb = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(wb, ws1, 'Ringkasan')
  XLSX.utils.book_append_sheet(wb, ws2, 'Detail Item')

  XLSX.writeFile(wb, `${filename}.xlsx`)
}
