<?php

namespace App\Inspector;

/**
 * Every stored calculation and document chain the Inspector re-checks, each as
 * its own SQL. Money is in cents, quantities in thousandths, tax rates in basis
 * points, exactly as stored; rounding is half up, as Money::lineTotal and Tax::of
 * define it. Engine-specific SQL (integer division, string joining, null-safe
 * comparison, "today") goes through Dialect so each check runs on SQLite and MySQL.
 */
final class Catalogue
{
    /** @return list<SqlCheck> */
    public static function all(): array
    {
        return [...self::arithmetic(), ...self::ledger(), ...self::flow(), ...self::measure()];
    }

    /** price × quantity, rounded half up to the cent */
    private static function line(string $price, string $qty): string
    {
        return Dialect::intDiv("($price) * ($qty) + 500", 1000);
    }

    /** tax of a net amount at a rate in basis points, rounded half up; nothing on zero or less */
    private static function tax(string $net, string $bp): string
    {
        return "(CASE WHEN ($net) <= 0 THEN 0 ELSE ".Dialect::intDiv("($net) * coalesce($bp, 0) + 5000", 10000).' END)';
    }

    /** The unit price was worked back from a total (auction, adjustment): allow the rounding of the unit price. */
    private static function within(string $expected, string $found, string $qty, string $rescaled): string
    {
        return "(CASE WHEN ($rescaled) AND abs(($expected) - ($found)) <= ".Dialect::intDiv("($qty)", 2000)." + 1 THEN ($found) ELSE ($expected) END)";
    }

    /** @return list<SqlCheck> */
    private static function arithmetic(): array
    {
        $l = fn (string $p, string $q) => self::line($p, $q);
        $t = fn (string $n, string $bp) => self::tax($n, $bp);
        $a = 'arithmetic';
        $rescaledQuote = '(q.adjusted_at IS NOT NULL OR q.original_total_cents IS NOT NULL OR EXISTS (SELECT 1 FROM auctions au WHERE au.rfq_id = q.rfq_id))';
        $rescaledPo = '(EXISTS (SELECT 1 FROM quotes q2 WHERE q2.id = po.quote_id AND (q2.adjusted_at IS NOT NULL OR q2.original_total_cents IS NOT NULL)) OR EXISTS (SELECT 1 FROM auctions au WHERE au.rfq_id = po.rfq_id))';

        return [
            // Requisitions
            new SqlCheck('requisition.line_total', $a, 'serious', 'Requisition line: estimated price × quantity is not the line total', 'requisition_items', 'requisitions', 'cents',
                'SELECT ri.id sid, r.number ref, CASE WHEN ri.est_price_cents IS NULL THEN 0 ELSE '.$l('ri.est_price_cents', 'ri.quantity_milli').' END expected, ri.total_cents found, ri.name note
                 FROM requisition_items ri JOIN requisitions r ON r.id = ri.requisition_id WHERE 1=1 {only}', ['requisitions' => 'r.id']),
            new SqlCheck('requisition.total', $a, 'serious', 'Requisition total is not the sum of its lines', 'requisitions', 'requisitions', 'cents',
                'SELECT r.id sid, r.number ref, coalesce((SELECT sum(total_cents) FROM requisition_items WHERE requisition_id = r.id), 0) expected, r.total_cents found FROM requisitions r WHERE 1=1 {only}', ['requisitions' => 'r.id']),

            // Quotations
            new SqlCheck('quote.line_total', $a, 'serious', 'Quotation line: unit price × requested quantity is not the line total', 'quote_items', 'rfqs', 'cents',
                'SELECT qi.id sid, rf.number ref, '.self::within('CASE WHEN qi.unit_price_cents IS NULL THEN 0 ELSE '.$l('qi.unit_price_cents', 'it.quantity_milli').' END', 'qi.total_cents', 'it.quantity_milli', $rescaledQuote).' expected, qi.total_cents found, it.name note
                 FROM quote_items qi JOIN quotes q ON q.id = qi.quote_id JOIN rfq_items it ON it.id = qi.rfq_item_id JOIN rfqs rf ON rf.id = q.rfq_id WHERE 1=1 {only}', ['rfqs' => 'rf.id']),
            new SqlCheck('quote.total', $a, 'serious', 'Quotation total is not the sum of its lines', 'quotes', 'rfqs', 'cents',
                'SELECT q.id sid, rf.number ref, coalesce((SELECT sum(total_cents) FROM quote_items WHERE quote_id = q.id), 0) expected, q.total_cents found, (SELECT name FROM suppliers WHERE id = q.supplier_id) note
                 FROM quotes q JOIN rfqs rf ON rf.id = q.rfq_id WHERE 1=1 {only}', ['rfqs' => 'rf.id']),

            // Purchase orders
            new SqlCheck('order.line_total', $a, 'serious', 'Order line: unit price × quantity is not the line total', 'purchase_order_items', 'purchase_orders', 'cents',
                'SELECT poi.id sid, po.number ref, '.self::within($l('poi.unit_price_cents', 'poi.quantity_milli'), 'poi.total_cents', 'poi.quantity_milli', $rescaledPo).' expected, poi.total_cents found, poi.name note
                 FROM purchase_order_items poi JOIN purchase_orders po ON po.id = poi.purchase_order_id WHERE 1=1 {only}', ['purchase_orders' => 'po.id']),
            new SqlCheck('order.line_tax', $a, 'serious', 'Order line: tax is not the rate applied to the line total', 'purchase_order_items', 'purchase_orders', 'cents',
                'SELECT poi.id sid, po.number ref, CASE WHEN poi.tax_code_id IS NULL THEN 0 ELSE '.$t('poi.total_cents', 'poi.tax_rate_bp').' END expected, coalesce(poi.tax_cents, 0) found, poi.name note
                 FROM purchase_order_items poi JOIN purchase_orders po ON po.id = poi.purchase_order_id WHERE 1=1 {only}', ['purchase_orders' => 'po.id']),
            new SqlCheck('order.total', $a, 'critical', 'Order total is not the sum of its lines', 'purchase_orders', 'purchase_orders', 'cents',
                'SELECT po.id sid, po.number ref, coalesce((SELECT sum(total_cents) FROM purchase_order_items WHERE purchase_order_id = po.id), 0) expected, po.total_cents found FROM purchase_orders po WHERE 1=1 {only}', ['purchase_orders' => 'po.id']),
            new SqlCheck('order.tax', $a, 'serious', 'Order tax is not the sum of its lines’ tax', 'purchase_orders', 'purchase_orders', 'cents',
                "SELECT po.id sid, po.number ref, coalesce((SELECT sum(coalesce(tax_cents, 0)) FROM purchase_order_items WHERE purchase_order_id = po.id AND coalesce(tax_kind, '') <> 'reverse'), 0) expected, coalesce(po.tax_cents, 0) found FROM purchase_orders po WHERE 1=1 {only}", ['purchase_orders' => 'po.id']),
            new SqlCheck('order.reverse_tax', $a, 'serious', 'Order reverse-charge tax is not the sum of its reverse-charge lines', 'purchase_orders', 'purchase_orders', 'cents',
                "SELECT po.id sid, po.number ref, coalesce((SELECT sum(coalesce(tax_cents, 0)) FROM purchase_order_items WHERE purchase_order_id = po.id AND tax_kind = 'reverse'), 0) expected, coalesce(po.reverse_tax_cents, 0) found FROM purchase_orders po WHERE 1=1 {only}", ['purchase_orders' => 'po.id']),

            // Invoices
            new SqlCheck('invoice.line_total', $a, 'critical', 'Invoice line: unit price × quantity is not the line total', 'invoice_items', 'invoices', 'cents',
                'SELECT ii.id sid, i.number ref, '.$l('ii.unit_price_cents', 'ii.quantity_milli').' expected, ii.total_cents found, (SELECT name FROM purchase_order_items WHERE id = ii.purchase_order_item_id) note
                 FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.line_tax', $a, 'serious', 'Invoice line: tax is not the order line’s rate applied to the line total', 'invoice_items', 'invoices', 'cents',
                'SELECT ii.id sid, i.number ref, '.$t('ii.total_cents', 'ii.tax_rate_bp').' expected, coalesce(ii.tax_cents, 0) found FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.rate_follows_order', $a, 'warning', 'Invoice line has another tax rate than its order line', 'invoice_items', 'invoices', 'bp',
                'SELECT ii.id sid, i.number ref, coalesce(poi.tax_rate_bp, 0) expected, coalesce(ii.tax_rate_bp, 0) found, poi.name note
                 FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id JOIN purchase_order_items poi ON poi.id = ii.purchase_order_item_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.total', $a, 'critical', 'Invoice total is not the sum of its lines', 'invoices', 'invoices', 'cents',
                'SELECT i.id sid, i.number ref, coalesce((SELECT sum(total_cents) FROM invoice_items WHERE invoice_id = i.id), 0) expected, i.total_cents found FROM invoices i WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.tax', $a, 'critical', 'Invoice tax is not the sum of its lines’ tax', 'invoices', 'invoices', 'cents',
                "SELECT i.id sid, i.number ref, coalesce((SELECT sum(coalesce(tax_cents, 0)) FROM invoice_items WHERE invoice_id = i.id AND coalesce(tax_kind, '') <> 'reverse'), 0) expected, coalesce(i.tax_cents, 0) found FROM invoices i WHERE 1=1 {only}", ['invoices' => 'i.id']),
            new SqlCheck('invoice.reverse_tax', $a, 'serious', 'Invoice reverse-charge tax is not the sum of its reverse-charge lines', 'invoices', 'invoices', 'cents',
                "SELECT i.id sid, i.number ref, coalesce((SELECT sum(coalesce(tax_cents, 0)) FROM invoice_items WHERE invoice_id = i.id AND tax_kind = 'reverse'), 0) expected, coalesce(i.reverse_tax_cents, 0) found FROM invoices i WHERE 1=1 {only}", ['invoices' => 'i.id']),
            new SqlCheck('invoice.over_order', $a, 'critical', 'Invoices on an order add up to more than the order', 'purchase_orders', 'purchase_orders', 'cents',
                "SELECT po.id sid, po.number ref, CASE WHEN s.n > po.total_cents THEN po.total_cents ELSE s.n END expected, s.n found
                 FROM purchase_orders po JOIN (SELECT purchase_order_id, sum(total_cents) n FROM invoices WHERE status <> 'rejected' GROUP BY purchase_order_id) s ON s.purchase_order_id = po.id WHERE 1=1 {only}", ['purchase_orders' => 'po.id']),

            // Credit notes
            new SqlCheck('credit.line_total', $a, 'serious', 'Credit note line: price × quantity is not the line total', 'credit_note_lines', 'invoices', 'cents',
                'SELECT cl.id sid, i.number ref, '.$l('cl.unit_price_cents', 'cl.quantity_milli').' expected, cl.total_cents found, cn.number note
                 FROM credit_note_lines cl JOIN credit_notes cn ON cn.id = cl.credit_note_id JOIN invoices i ON i.id = cn.invoice_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('credit.line_tax', $a, 'serious', 'Credit note line: tax only on standard-rate lines, at the invoice line’s rate', 'credit_note_lines', 'invoices', 'cents',
                "SELECT cl.id sid, i.number ref, CASE WHEN ii.tax_kind = 'standard' THEN ".$t('cl.total_cents', 'ii.tax_rate_bp')." ELSE 0 END expected, coalesce(cl.tax_cents, 0) found, cn.number note
                 FROM credit_note_lines cl JOIN credit_notes cn ON cn.id = cl.credit_note_id JOIN invoices i ON i.id = cn.invoice_id JOIN invoice_items ii ON ii.id = cl.invoice_item_id WHERE 1=1 {only}", ['invoices' => 'i.id']),
            new SqlCheck('credit.total', $a, 'serious', 'Credit note total or tax is not the sum of its lines', 'credit_notes', 'invoices', 'cents',
                'SELECT cn.id sid, i.number ref, coalesce((SELECT sum(total_cents) FROM credit_note_lines WHERE credit_note_id = cn.id), 0) * 1000000000 + coalesce((SELECT sum(coalesce(tax_cents, 0)) FROM credit_note_lines WHERE credit_note_id = cn.id), 0) expected,
                 cn.total_cents * 1000000000 + coalesce(cn.tax_cents, 0) found, cn.number note FROM credit_notes cn JOIN invoices i ON i.id = cn.invoice_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('credit.over_line', $a, 'critical', 'Credit notes on an invoice line add up to more than the line', 'invoice_items', 'invoices', 'cents',
                "SELECT ii.id sid, i.number ref, CASE WHEN s.n > ii.total_cents THEN ii.total_cents ELSE s.n END expected, s.n found
                 FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id JOIN (SELECT cl.invoice_item_id, sum(cl.total_cents) n FROM credit_note_lines cl JOIN credit_notes cn ON cn.id = cl.credit_note_id WHERE cn.status <> 'cancelled' GROUP BY cl.invoice_item_id) s ON s.invoice_item_id = ii.id WHERE 1=1 {only}", ['invoices' => 'i.id']),

            // Contracts and releases
            new SqlCheck('release.line_total', $a, 'serious', 'Release line: unit price × quantity is not the line total', 'contract_release_items', 'contracts', 'cents',
                'SELECT ci.id sid, c.number ref, '.$l('ci.unit_price_cents', 'ci.quantity_milli').' expected, ci.total_cents found, cr.number note
                 FROM contract_release_items ci JOIN contract_releases cr ON cr.id = ci.contract_release_id JOIN contracts c ON c.id = cr.contract_id WHERE 1=1 {only}', ['contracts' => 'c.id']),
            new SqlCheck('release.total', $a, 'serious', 'Release total is not the sum of its lines', 'contract_releases', 'contracts', 'cents',
                'SELECT cr.id sid, c.number ref, coalesce((SELECT sum(total_cents) FROM contract_release_items WHERE contract_release_id = cr.id), 0) expected, cr.total_cents found, cr.number note
                 FROM contract_releases cr JOIN contracts c ON c.id = cr.contract_id WHERE 1=1 {only}', ['contracts' => 'c.id']),
            new SqlCheck('contract.released', $a, 'critical', 'Contract “released” is not the sum of its releases that are not cancelled', 'contracts', 'contracts', 'cents',
                "SELECT c.id sid, c.number ref, coalesce((SELECT sum(total_cents) FROM contract_releases WHERE contract_id = c.id AND status <> 'cancelled'), 0) expected, coalesce(c.released_cents, 0) found FROM contracts c WHERE 1=1 {only}", ['contracts' => 'c.id']),
            new SqlCheck('contract.over_ceiling', $a, 'critical', 'Contract releases go over the contract ceiling', 'contracts', 'contracts', 'cents',
                'SELECT c.id sid, c.number ref, c.ceiling_cents expected, CASE WHEN c.released_cents > c.ceiling_cents THEN c.released_cents ELSE c.ceiling_cents END found FROM contracts c WHERE c.ceiling_cents IS NOT NULL {only}', ['contracts' => 'c.id']),

            // Marketplace
            new SqlCheck('market.line_total', $a, 'serious', 'Marketplace order line: price × quantity is not the line total', 'market_order_items', 'market_orders', 'cents',
                'SELECT mi.id sid, mo.number ref, '.$l('mi.unit_price_cents', 'mi.quantity_milli').' expected, mi.total_cents found, mi.name note
                 FROM market_order_items mi JOIN market_orders mo ON mo.id = mi.market_order_id WHERE 1=1 {only}', ['market_orders' => 'mo.id']),
            new SqlCheck('market.total', $a, 'critical', 'Marketplace order total is not the sum of its lines', 'market_orders', 'market_orders', 'cents',
                'SELECT mo.id sid, mo.number ref, coalesce((SELECT sum(total_cents) FROM market_order_items WHERE market_order_id = mo.id), 0) expected, mo.total_cents found FROM market_orders mo WHERE 1=1 {only}', ['market_orders' => 'mo.id']),

            // Payment runs
            new SqlCheck('payrun.total', $a, 'critical', 'Payment run total or discount is not the sum of its invoices', 'payment_runs', 'payment_runs', 'cents',
                'SELECT pr.id sid, pr.number ref, coalesce((SELECT sum(amount_cents) FROM payment_run_items WHERE payment_run_id = pr.id), 0) expected, pr.total_cents found FROM payment_runs pr WHERE 1=1 {only}', ['payment_runs' => 'pr.id']),
            new SqlCheck('payrun.discount', $a, 'critical', 'Payment run discount is not the sum of its invoices’ discounts', 'payment_runs', 'payment_runs', 'cents',
                'SELECT pr.id sid, pr.number ref, coalesce((SELECT sum(discount_cents) FROM payment_run_items WHERE payment_run_id = pr.id), 0) expected, coalesce(pr.discount_cents, 0) found FROM payment_runs pr WHERE 1=1 {only}', ['payment_runs' => 'pr.id']),
            new SqlCheck('payrun.amount', $a, 'critical', 'Payment run pays another amount than the invoice total with tax', 'payment_run_items', 'payment_runs', 'cents',
                'SELECT it.id sid, pr.number ref, i.total_cents + coalesce(i.tax_cents, 0) expected, it.amount_cents found, i.number note
                 FROM payment_run_items it JOIN payment_runs pr ON pr.id = it.payment_run_id JOIN invoices i ON i.id = it.invoice_id WHERE 1=1 {only}', ['payment_runs' => 'pr.id']),
            new SqlCheck('payrun.credit_notes', $a, 'serious', 'Payment run pays an invoice without taking off its applied credit notes', 'payment_run_items', 'payment_runs', 'cents',
                "SELECT it.id sid, pr.number ref, ".Dialect::greatest('0', "i.total_cents + coalesce(i.tax_cents, 0) - coalesce((SELECT sum(total_cents + coalesce(tax_cents, 0)) FROM credit_notes WHERE invoice_id = i.id AND status = 'applied'), 0)")." expected, it.amount_cents found, i.number note
                 FROM payment_run_items it JOIN payment_runs pr ON pr.id = it.payment_run_id JOIN invoices i ON i.id = it.invoice_id WHERE pr.status <> 'cancelled' {only}", ['payment_runs' => 'pr.id']),
            new SqlCheck('payrun.supplier', $a, 'critical', 'Payment run line is booked to another supplier than its invoice', 'payment_run_items', 'payment_runs', 'text',
                'SELECT it.id sid, pr.number ref, (SELECT name FROM suppliers WHERE id = i.supplier_id) expected, (SELECT name FROM suppliers WHERE id = it.supplier_id) found, i.number note
                 FROM payment_run_items it JOIN payment_runs pr ON pr.id = it.payment_run_id JOIN invoices i ON i.id = it.invoice_id WHERE 1=1 {only}', ['payment_runs' => 'pr.id']),

            // Approvals
            new SqlCheck('approval.amount', $a, 'warning', 'Approval is waiting on an amount the document no longer has', 'approvals', null, 'cents',
                "SELECT ap.id sid, ap.reference ref, CASE ap.subject_type
                    WHEN 'purchase_order' THEN (SELECT total_cents FROM purchase_orders WHERE id = ap.subject_id)
                    WHEN 'invoice' THEN (SELECT total_cents FROM invoices WHERE id = ap.subject_id)
                    WHEN 'requisition' THEN (SELECT total_cents FROM requisitions WHERE id = ap.subject_id)
                    WHEN 'contract' THEN (SELECT coalesce(ceiling_cents, 0) FROM contracts WHERE id = ap.subject_id)
                    ELSE ap.amount_cents END expected, ap.amount_cents found, ap.subject_type note
                 FROM approvals ap WHERE ap.status = 'pending' {only}", []),
        ];
    }

    /** @return list<SqlCheck> */
    private static function ledger(): array
    {
        $a = 'ledger';
        $wh = Dialect::same('m.warehouse_id', 'sl.warehouse_id');

        return [
            new SqlCheck('stock.on_hand', $a, 'critical', 'Stock on hand is not the sum of its movements', 'stock_levels', null, 'milli',
                "SELECT sl.id sid, (SELECT p.name FROM offers o JOIN products p ON p.id = o.product_id WHERE o.id = sl.offer_id) ref, coalesce((SELECT sum(quantity_milli) FROM stock_moves m WHERE m.offer_id = sl.offer_id AND $wh), 0) expected, sl.on_hand_milli found,
                 (SELECT name FROM warehouses WHERE id = sl.warehouse_id) note FROM stock_levels sl WHERE 1=1 {only}", ['stock_levels' => 'sl.id']),
            new SqlCheck('stock.reserved', $a, 'serious', 'Reserved stock is not the sum of its reservations', 'stock_levels', null, 'milli',
                "SELECT sl.id sid, (SELECT p.name FROM offers o JOIN products p ON p.id = o.product_id WHERE o.id = sl.offer_id) ref, coalesce((SELECT sum(reserved_milli) FROM stock_moves m WHERE m.offer_id = sl.offer_id AND $wh), 0) expected, sl.reserved_milli found,
                 (SELECT name FROM warehouses WHERE id = sl.warehouse_id) note FROM stock_levels sl WHERE 1=1 {only}", ['stock_levels' => 'sl.id']),
            new SqlCheck('stock.balance', $a, 'warning', 'The last stock movement’s balance is not the stock on hand', 'stock_levels', null, 'milli',
                "SELECT sl.id sid, (SELECT p.name FROM offers o JOIN products p ON p.id = o.product_id WHERE o.id = sl.offer_id) ref, sl.on_hand_milli expected,
                 (SELECT balance_milli FROM stock_moves m WHERE m.offer_id = sl.offer_id AND $wh ORDER BY m.id DESC LIMIT 1) found
                 FROM stock_levels sl WHERE EXISTS (SELECT 1 FROM stock_moves m WHERE m.offer_id = sl.offer_id AND $wh) {only}", ['stock_levels' => 'sl.id']),
            new SqlCheck('stock.negative', $a, 'critical', 'Stock below zero or more reserved than on hand', 'stock_levels', null, 'milli',
                'SELECT sl.id sid, (SELECT p.name FROM offers o JOIN products p ON p.id = o.product_id WHERE o.id = sl.offer_id) ref, CASE WHEN sl.on_hand_milli < 0 THEN 0 ELSE sl.on_hand_milli END expected,
                 CASE WHEN sl.on_hand_milli < 0 THEN sl.on_hand_milli WHEN sl.reserved_milli > sl.on_hand_milli OR sl.reserved_milli < 0 THEN sl.reserved_milli ELSE sl.on_hand_milli END found FROM stock_levels sl WHERE 1=1 {only}', ['stock_levels' => 'sl.id']),
            new SqlCheck('stock.offer', $a, 'serious', 'The quantity buyers can order is not the free stock in the warehouses', 'offers', null, 'milli',
                'SELECT o.id sid, (SELECT name FROM products WHERE id = o.product_id) ref, '.Dialect::greatest('0', '(SELECT sum(on_hand_milli - reserved_milli) FROM stock_levels WHERE offer_id = o.id)').' expected, coalesce(o.stock_milli, 0) found,
                 (SELECT name FROM stores WHERE id = o.store_id) note FROM offers o WHERE EXISTS (SELECT 1 FROM stock_levels WHERE offer_id = o.id) {only}', ['offers' => 'o.id']),
        ];
    }

    /** @return list<SqlCheck> */
    private static function flow(): array
    {
        $a = 'flow';
        $today = Dialect::today();
        $tomorrow = Dialect::todayPlus(1);
        $now = Dialect::now();
        $stamp = fn (string $col, string $statuses) => "SELECT po.id sid, po.number ref, 'set' expected, CASE WHEN po.$col IS NULL THEN 'missing' ELSE 'set' END found, po.status note FROM purchase_orders po WHERE po.status IN ($statuses) {only}";
        $order = fn (string $a1, string $a2) => "SELECT po.id sid, po.number ref, po.$a1 expected, CASE WHEN po.$a2 < po.$a1 THEN po.$a2 ELSE po.$a1 END found, '$a1 ≤ $a2' note FROM purchase_orders po WHERE po.$a1 IS NOT NULL AND po.$a2 IS NOT NULL {only}";

        return [
            new SqlCheck('order.issued_at', $a, 'serious', 'Order past draft has no issue date', 'purchase_orders', 'purchase_orders', 'text', $stamp('issued_at', "'issued','acknowledged','in_transit','delivered','invoiced'"), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.acknowledged_at', $a, 'warning', 'Acknowledged order has no acknowledgement date', 'purchase_orders', 'purchase_orders', 'text', $stamp('acknowledged_at', "'acknowledged','in_transit','delivered','invoiced'"), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.delivered_at', $a, 'serious', 'Delivered order has no delivery date', 'purchase_orders', 'purchase_orders', 'text', $stamp('delivered_at', "'delivered','invoiced'"), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.invoiced_at', $a, 'warning', 'Invoiced order has no invoicing date', 'purchase_orders', 'purchase_orders', 'text', $stamp('invoiced_at', "'invoiced'"), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.cancelled_at', $a, 'warning', 'Cancelled order has no cancellation date', 'purchase_orders', 'purchase_orders', 'text', $stamp('cancelled_at', "'cancelled'"), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.dates_ack', $a, 'warning', 'Order acknowledged before it was issued', 'purchase_orders', 'purchase_orders', 'date', $order('issued_at', 'acknowledged_at'), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.dates_ship', $a, 'warning', 'Order shipped before it was acknowledged', 'purchase_orders', 'purchase_orders', 'date', $order('acknowledged_at', 'shipped_at'), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.dates_deliver', $a, 'warning', 'Order delivered before it was issued', 'purchase_orders', 'purchase_orders', 'date', $order('issued_at', 'delivered_at'), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.dates_invoice', $a, 'warning', 'Order invoiced before it was delivered', 'purchase_orders', 'purchase_orders', 'date', $order('delivered_at', 'invoiced_at'), ['purchase_orders' => 'po.id']),
            new SqlCheck('order.invoiced_without_invoice', $a, 'serious', 'Order marked invoiced but no invoice exists for it', 'purchase_orders', 'purchase_orders', 'text',
                "SELECT po.id sid, po.number ref, 'invoice' expected, CASE WHEN EXISTS (SELECT 1 FROM invoices WHERE purchase_order_id = po.id AND status <> 'rejected') THEN 'invoice' ELSE 'none' END found FROM purchase_orders po WHERE po.status = 'invoiced' {only}", ['purchase_orders' => 'po.id']),
            new SqlCheck('order.received_over', $a, 'warning', 'More was received than ordered on an order line', 'purchase_order_items', 'purchase_orders', 'milli',
                'SELECT poi.id sid, po.number ref, CASE WHEN r.n > poi.quantity_milli THEN poi.quantity_milli ELSE r.n END expected, r.n found, poi.name note
                 FROM purchase_order_items poi JOIN purchase_orders po ON po.id = poi.purchase_order_id
                 JOIN (SELECT purchase_order_item_id, sum(accepted_milli) n FROM goods_receipt_items GROUP BY purchase_order_item_id) r ON r.purchase_order_item_id = poi.id WHERE 1=1 {only}', ['purchase_orders' => 'po.id']),
            new SqlCheck('invoice.over_received', $a, 'serious', 'More was invoiced than received on an order line', 'purchase_order_items', 'purchase_orders', 'milli',
                "SELECT poi.id sid, po.number ref, CASE WHEN inv.n > coalesce(r.n, 0) + coalesce(sa.n, 0) THEN coalesce(r.n, 0) + coalesce(sa.n, 0) ELSE inv.n END expected, inv.n found, poi.name note
                 FROM purchase_order_items poi JOIN purchase_orders po ON po.id = poi.purchase_order_id
                 JOIN (SELECT ii.purchase_order_item_id, sum(ii.quantity_milli) n FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE i.status <> 'rejected' GROUP BY ii.purchase_order_item_id) inv ON inv.purchase_order_item_id = poi.id
                 LEFT JOIN (SELECT purchase_order_item_id, sum(accepted_milli) n FROM goods_receipt_items GROUP BY purchase_order_item_id) r ON r.purchase_order_item_id = poi.id
                 LEFT JOIN (SELECT l.purchase_order_item_id, sum(l.accepted_milli) n FROM service_act_lines l JOIN service_acts s ON s.id = l.service_act_id WHERE s.status = 'accepted' GROUP BY l.purchase_order_item_id) sa ON sa.purchase_order_item_id = poi.id WHERE 1=1 {only}", ['purchase_orders' => 'po.id']),
            new SqlCheck('invoice.paid_at', $a, 'serious', 'Paid invoice has no payment date', 'invoices', 'invoices', 'text',
                "SELECT i.id sid, i.number ref, 'set' expected, CASE WHEN i.paid_at IS NULL THEN 'missing' ELSE 'set' END found FROM invoices i WHERE i.status = 'paid' {only}", ['invoices' => 'i.id']),
            new SqlCheck('invoice.due_before_issue', $a, 'warning', 'Invoice is due before it was issued', 'invoices', 'invoices', 'date',
                'SELECT i.id sid, i.number ref, date(i.issued_on) expected, CASE WHEN date(i.due_on) < date(i.issued_on) THEN date(i.due_on) ELSE date(i.issued_on) END found FROM invoices i WHERE i.due_on IS NOT NULL AND i.issued_on IS NOT NULL {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.supplier', $a, 'critical', 'Invoice is from another supplier than its order', 'invoices', 'invoices', 'text',
                'SELECT i.id sid, i.number ref, (SELECT name FROM suppliers WHERE id = po.supplier_id) expected, (SELECT name FROM suppliers WHERE id = i.supplier_id) found, po.number note FROM invoices i JOIN purchase_orders po ON po.id = i.purchase_order_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.currency', $a, 'serious', 'Invoice is in another currency than its order', 'invoices', 'invoices', 'text',
                'SELECT i.id sid, i.number ref, po.currency expected, i.currency found, po.number note FROM invoices i JOIN purchase_orders po ON po.id = i.purchase_order_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('invoice.line_of_order', $a, 'critical', 'Invoice line belongs to another order', 'invoice_items', 'invoices', 'text',
                'SELECT ii.id sid, i.number ref, (SELECT number FROM purchase_orders WHERE id = i.purchase_order_id) expected, (SELECT p.number FROM purchase_order_items x JOIN purchase_orders p ON p.id = x.purchase_order_id WHERE x.id = ii.purchase_order_item_id) found
                 FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('order.supplier_of_quote', $a, 'critical', 'Order goes to another supplier than the quotation it was awarded from', 'purchase_orders', 'purchase_orders', 'text',
                'SELECT po.id sid, po.number ref, (SELECT name FROM suppliers WHERE id = q.supplier_id) expected, (SELECT name FROM suppliers WHERE id = po.supplier_id) found FROM purchase_orders po JOIN quotes q ON q.id = po.quote_id WHERE 1=1 {only}', ['purchase_orders' => 'po.id']),
            new SqlCheck('order.unit_of_request', $a, 'warning', 'Order line has another unit than the requested item', 'purchase_order_items', 'purchase_orders', 'text',
                'SELECT poi.id sid, po.number ref, it.unit expected, poi.unit found, poi.name note FROM purchase_order_items poi JOIN purchase_orders po ON po.id = poi.purchase_order_id JOIN rfq_items it ON it.id = poi.rfq_item_id WHERE 1=1 {only}', ['purchase_orders' => 'po.id']),
            new SqlCheck('credit.supplier', $a, 'critical', 'Credit note is booked to another supplier or order than its invoice', 'credit_notes', 'invoices', 'text',
                'SELECT cn.id sid, i.number ref, '.Dialect::concat('i.supplier_id', "'/'", 'i.purchase_order_id').' expected, '.Dialect::concat('cn.supplier_id', "'/'", 'cn.purchase_order_id').' found, cn.number note FROM credit_notes cn JOIN invoices i ON i.id = cn.invoice_id WHERE 1=1 {only}', ['invoices' => 'i.id']),
            new SqlCheck('receipt.future', $a, 'warning', 'Goods received on a day that has not come yet', 'goods_receipts', 'purchase_orders', 'date',
                "SELECT g.id sid, (SELECT number FROM purchase_orders WHERE id = g.purchase_order_id) ref, $tomorrow expected, CASE WHEN date(g.received_on) > $tomorrow THEN date(g.received_on) ELSE $tomorrow END found, g.number note FROM goods_receipts g WHERE 1=1 {only}", ['purchase_orders' => 'g.purchase_order_id']),
            new SqlCheck('market.dates', $a, 'warning', 'Marketplace order status has no date', 'market_orders', 'market_orders', 'text',
                "SELECT mo.id sid, mo.number ref, 'set' expected, CASE WHEN (mo.status = 'confirmed' AND mo.confirmed_at IS NULL) OR (mo.status = 'ready' AND mo.ready_at IS NULL) OR (mo.status = 'delivered' AND mo.delivered_at IS NULL) OR (mo.status = 'cancelled' AND mo.cancelled_at IS NULL) THEN 'missing' ELSE 'set' END found, mo.status note FROM market_orders mo WHERE 1=1 {only}", ['market_orders' => 'mo.id']),
            new SqlCheck('payrun.paid_invoices', $a, 'serious', 'Payment run is paid but an invoice in it is not marked paid', 'payment_run_items', 'payment_runs', 'text',
                "SELECT it.id sid, pr.number ref, 'paid' expected, i.status found, i.number note FROM payment_run_items it JOIN payment_runs pr ON pr.id = it.payment_run_id JOIN invoices i ON i.id = it.invoice_id WHERE pr.status = 'paid' {only}", ['payment_runs' => 'pr.id']),
            // Who decides: nobody approves what they asked for themselves (the services refuse it, so a row like that came from elsewhere).
            new SqlCheck('approval.own_requisition', $a, 'serious', 'Requisition step decided by the person who requested it', 'requisition_approvals', 'requisitions', 'text',
                "SELECT ra.id sid, r.number ref, 'another person' expected, (SELECT name FROM users WHERE id = ra.approver_id) found, ra.label note FROM requisition_approvals ra JOIN requisitions r ON r.id = ra.requisition_id WHERE ra.status IN ('approved','rejected') AND ra.approver_id = r.requester_id {only}", ['requisitions' => 'r.id']),
            new SqlCheck('approval.own_request', $a, 'serious', 'Approval decided by the person who sent it for approval', 'approvals', null, 'text',
                "SELECT ap.id sid, ap.reference ref, 'another person' expected, (SELECT name FROM users WHERE id = ap.approver_id) found, ap.label note FROM approvals ap WHERE ap.status IN ('approved','rejected') AND ap.approver_id = ap.requested_by {only}", []),
            // A status and the date it depends on say the same thing.
            new SqlCheck('contract.expired_early', $a, 'warning', 'Contract marked expired before its end date, with no reason given', 'contracts', 'contracts', 'date',
                "SELECT c.id sid, c.number ref, date(c.ends_on) expected, $today found, c.status note FROM contracts c WHERE c.status = 'expired' AND c.end_reason IS NULL AND date(c.ends_on) >= $today {only}", ['contracts' => 'c.id']),
            new SqlCheck('contract.active_past_end', $a, 'warning', 'Contract still active after its end date', 'contracts', 'contracts', 'date',
                "SELECT c.id sid, c.number ref, date(c.ends_on) expected, $today found, c.status note FROM contracts c WHERE c.status = 'active' AND date(c.ends_on) < $today {only}", ['contracts' => 'c.id']),
            new SqlCheck('rfq.open_past_deadline', $a, 'warning', 'Request for quotation still open after its deadline', 'rfqs', 'rfqs', 'date',
                "SELECT r.id sid, r.number ref, date(r.deadline_at) expected, $today found, r.status note FROM rfqs r WHERE r.status = 'open' AND r.deleted_at IS NULL AND r.deadline_at < $now {only}", ['rfqs' => 'r.id']),
            new SqlCheck('task.done_by', $a, 'warning', 'Worker task marked done with nobody recorded as doing it', 'worker_tasks', 'market_orders', 'text',
                "SELECT t.id sid, (SELECT number FROM market_orders WHERE id = t.market_order_id) ref, 'set' expected, 'missing' found, t.type note FROM worker_tasks t WHERE t.status = 'done' AND t.done_by IS NULL {only}", ['market_orders' => 't.market_order_id']),
            new SqlCheck('assessment.unassigned_decided', $a, 'warning', 'Field assessment decided while nobody was assigned to it', 'field_assessments', null, 'text',
                "SELECT f.id sid, f.number ref, 'assigned' expected, 'nobody' found, f.status note FROM field_assessments f WHERE f.status IN ('approved','rejected') AND f.assigned_to IS NULL {only}", []),
            new SqlCheck('payrun.dates', $a, 'warning', 'Payment run dates out of order: created, approved, paid', 'payment_runs', 'payment_runs', 'date',
                "SELECT pr.id sid, pr.number ref, 'created ≤ approved ≤ paid' expected, ".Dialect::concat('date(pr.created_at)', "' / '", "coalesce(date(pr.approved_at), '-')", "' / '", "coalesce(date(pr.paid_at), '-')")." found FROM payment_runs pr
                 WHERE (pr.approved_at IS NOT NULL AND pr.approved_at < pr.created_at) OR (pr.paid_at IS NOT NULL AND pr.approved_at IS NOT NULL AND pr.paid_at < pr.approved_at) {only}", ['payment_runs' => 'pr.id']),
            new SqlCheck('payrun.paid_day', $a, 'warning', 'Invoice in a paid payment run carries another payment day than the run', 'payment_run_items', 'payment_runs', 'date',
                "SELECT it.id sid, pr.number ref, date(pr.paid_at) expected, date(i.paid_at) found, i.number note FROM payment_run_items it JOIN payment_runs pr ON pr.id = it.payment_run_id JOIN invoices i ON i.id = it.invoice_id
                 WHERE pr.status = 'paid' AND pr.paid_at IS NOT NULL AND i.paid_at IS NOT NULL AND date(i.paid_at) <> date(pr.paid_at) {only}", ['payment_runs' => 'pr.id']),
        ];
    }

    /** "10 packs of 25 kg" must give 250 kg, along the whole chain. @return list<SqlCheck> */
    private static function measure(): array
    {
        $a = 'measure';
        $total = fn (string $t, string $alias, string $doc, string $docTable, string $join, string $name) => new SqlCheck("measure.total.$t", $a, 'serious', 'Packages × measure per package is not the total measure', $t, $docTable, 'milli',
            "SELECT $alias.id sid, d.number ref, ".Dialect::intDiv("$alias.quantity_milli * $alias.per_pack_milli + 500", 1000)." expected, $alias.total_measure_milli found, ".Dialect::concat($name, "' ('", "$alias.per_pack_unit", "')'")." note
             FROM $t $alias JOIN $doc d ON $join WHERE $alias.per_pack_milli IS NOT NULL {only}", [$docTable => 'd.id']);

        return [
            $total('purchase_order_items', 'x', 'purchase_orders', 'purchase_orders', 'd.id = x.purchase_order_id', 'x.name'),
            $total('rfq_items', 'x', 'rfqs', 'rfqs', 'd.id = x.rfq_id', 'x.name'),
            $total('requisition_items', 'x', 'requisitions', 'requisitions', 'd.id = x.requisition_id', 'x.name'),
            $total('market_order_items', 'x', 'market_orders', 'market_orders', 'd.id = x.market_order_id', 'x.name'),
            new SqlCheck('measure.total.invoice_items', $a, 'serious', 'Invoiced packages × the order line’s measure per package is not the total measure', 'invoice_items', 'invoices', 'milli',
                "SELECT ii.id sid, i.number ref, ".Dialect::intDiv('ii.quantity_milli * poi.per_pack_milli + 500', 1000)." expected, ii.total_measure_milli found, ".Dialect::concat('poi.name', "' ('", 'poi.per_pack_unit', "')'")." note
                 FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id JOIN purchase_order_items poi ON poi.id = ii.purchase_order_item_id WHERE poi.per_pack_milli IS NOT NULL {only}", ['invoices' => 'i.id']),
            new SqlCheck('measure.chain', $a, 'serious', 'Order line has another measure per package than the requested item', 'purchase_order_items', 'purchase_orders', 'text',
                "SELECT poi.id sid, po.number ref, ".Dialect::concat('it.per_pack_milli', "' '", 'it.per_pack_unit')." expected, coalesce(".Dialect::concat('poi.per_pack_milli', "' '", 'poi.per_pack_unit').", '-') found, poi.name note
                 FROM purchase_order_items poi JOIN purchase_orders po ON po.id = poi.purchase_order_id JOIN rfq_items it ON it.id = poi.rfq_item_id WHERE it.per_pack_milli IS NOT NULL {only}", ['purchase_orders' => 'po.id']),
            new SqlCheck('measure.market_offer', $a, 'warning', 'Marketplace line has another measure per package than its offer', 'market_order_items', 'market_orders', 'text',
                "SELECT mi.id sid, mo.number ref, ".Dialect::concat('o.per_pack_milli', "' '", 'o.per_pack_unit')." expected, coalesce(".Dialect::concat('mi.per_pack_milli', "' '", 'mi.per_pack_unit').", '-') found, mi.name note
                 FROM market_order_items mi JOIN market_orders mo ON mo.id = mi.market_order_id JOIN offers o ON o.id = mi.offer_id WHERE o.per_pack_milli IS NOT NULL {only}", ['market_orders' => 'mo.id']),
        ];
    }
}
