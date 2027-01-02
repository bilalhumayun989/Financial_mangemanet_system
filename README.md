# QYH · Financial Management System

A yarn-trading accounts system: contracts, D.O.s / sale vouchers, purchases, cash, journals, brokerage, stock, ledgers, trial balance and year-end profit distribution.

Every money screen follows one rule: **you save an entry → it waits in the Day Book → you post it there → only then does it reach the books** (ledgers, trial balance, balance sheet). Sale vouchers / D.O.s have one extra step: after posting, they are **confirmed on the Dashboard**.

---

## Contents

1. [Setup and running](#1-setup-and-running)
2. [How everything connects](#2-how-everything-connects)
   - [What changes what (cause → effect)](#what-changes-what-cause--effect)
   - [Links between pages](#links-between-pages)
3. [Keyboard: works on every page](#3-keyboard-works-on-every-page)
4. [Top menu](#4-top-menu)
5. [Page toolbar (under the menu)](#5-page-toolbar-under-the-menu)
6. [Dashboard](#6-dashboard)
7. [Parties (Add Party)](#7-parties-add-party)
8. [Chart of Accounts](#8-chart-of-accounts)
9. [Yarn Quality / SKU](#9-yarn-quality--sku)
10. [Sale Contract](#10-sale-contract)
11. [Sale Voucher / D.O.](#11-sale-voucher--do)
12. [Purchase Contract](#12-purchase-contract)
13. [Purchase Voucher](#13-purchase-voucher)
14. [Cash Payment and Cash Receipt](#14-cash-payment-and-cash-receipt)
    - [Cash Reconciliation](#cash-reconciliation)
15. [Journal Voucher](#15-journal-voucher)
16. [Other entry pages](#16-other-entry-pages)
17. [Day Book](#17-day-book)
18. [Reports](#18-reports)
19. [Year-end Profit & Loss](#19-year-end-profit--loss)
20. [What each entry posts (debit / credit)](#20-what-each-entry-posts-debit--credit)
21. [Rules the system enforces](#21-rules-the-system-enforces)
22. [Logins, users and roles](#22-logins-users-and-roles)
23. [Encryption](#23-encryption)
24. [For developers](#24-for-developers)

---

## 1. Setup and running

Requirements: PHP 8.4, Composer, Node.js, MySQL.

```bash
composer install
npm install
cp .env.example .env        # then set DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate    # only on a new, empty install: this key opens the saved data (see 23.1)
php artisan migrate         # also run this after every update
php artisan app:make-owner you@example.com   # the first login; asks for a password
npm run build               # or: composer run dev   (runs server + Vite together)
php artisan serve
```

Optional `.env` setting:

| Setting | What it does |
|---|---|
| `SALE_DO_OVERRIDE_PIN=1234` | PIN that lets you confirm a D.O. even when the buyer is over their credit limit. Leave empty to never allow overrides: then receive a payment or raise the credit limit to confirm. |

> **After pulling the latest code, run `php artisan migrate`.** The newest one renumbers the Chart of Accounts into thousands (section 8); the chart page needs it.

---

## 2. How everything connects

```mermaid
flowchart LR
    P[Parties & Chart of A/C] --> SC[Sale Contract]
    P --> PC[Purchase Contract]
    SC --> SV[Sale Voucher / D.O.]
    PC --> PV[Purchase Voucher]
    P --> CASH[Cash Payment / Receipt]
    P --> JV[Journal Voucher]

    SV -->|saved as Draft| DB[Day Book]
    PV -->|saved, not posted| DB
    CASH --> DB
    JV --> DB

    DB -->|Post| BOOKS[(Journals)]
    DB -->|Post a D.O.| DASH[Dashboard: Confirm]
    DASH -->|Confirm: credit check, sale booked, D.O. locked| BOOKS
    DB -->|Mark work complete| BOOKS

    BOOKS --> L[Main Ledger]
    BOOKS --> TB[Trial Balance]
    BOOKS --> BS[Balance Sheet / Income Statement]
    BOOKS --> YE[Year-end P&L]
```

**Life of a D.O. / sale voucher**

| Step | Where | Status shown | What happens |
|---|---|---|---|
| 1. Save | Sale Voucher page | *Draft · post in Day Book* | Saved. Bags are reserved against stock. Nothing in the books yet. |
| 2. Post | Day Book → **Post** | *Posted · confirm on Dashboard* | Appears on the Dashboard under *Posted D.O.s · Awaiting Confirmation*. Still not in the books. Can be **Unposted**. |
| 3. Confirm | Dashboard → **Confirm** | *Confirmed* | Credit-limit check, contract-quantity check, then the sale is booked (Buyer Dr / Sales Cr). The D.O. is **locked**: no edit, no delete, no unpost. |
| 4. Work complete | Day Book → **Mark work complete** | *Work complete* | Stock leaves the godown (cost of goods sold is booked) and the **broker's commission** is booked to the broker's account. |

All other entries (purchase, cash, journal, expenses) only need step 2: **Post** in the Day Book.

### What changes what (cause → effect)

What each action changes, and every page or report where you will then see it.

| You do this | Where | What changes | Where it then shows up |
|---|---|---|---|
| **Add a party** | Parties page, or the **+** in any Buyer / Supplier / Broker box | Party + its own ledger account (code from its type's range). An opening balance becomes a journal. | Party boxes on every entry page, Chart of A/C, Main Ledger, Trial Balance, Ledger Summary, Account Index |
| **Change a party's opening balance** | Parties page | Its opening-balance journal is updated (or removed at 0) | Main Ledger opening line, Trial Balance, Balance Sheet |
| **Set as Broker** / type **`b.ali`** | Parties page or any Broker box | Separate brokerage account **B.Ali** under 20000 Brokery Khata | Broker boxes, Monthly Brokerage broker list, Ali's Main Ledger (shown together with Ali), Trial Balance |
| **Delete a party** | Parties page | Deleted if unused; otherwise **deactivated** (ledger kept, no new postings) | Disappears from party boxes |
| **Add / rename a yarn quality** | Yarn Quality / SKU page, or by typing a new quality in any entry page | One SKU per quality. Renaming updates every saved entry with that SKU. | Yarn boxes everywhere, Stock Report, Daily Sale / Purchase Paper filters |
| **Save a Sale Contract** | Sale Contract | Contract with *remaining bags*, the broker and the brokerage rate | Sale Voucher → Contract box, Contract Ledger (issued / remaining), Monthly Brokerage (rate and broker come from here) |
| **Save a Purchase Contract** | Purchase Contract | Contract with agreed terms and broker | Purchase Voucher → Purchase Contract box |
| **Save a Sale Voucher / D.O.** | Sale Voucher | Draft. Its bags count as sold. More bags than you purchased are allowed: they show as **oversold**. | Day Book (Posted = N, **Post** button), Dashboard card "… unposted in Day Book", Dashboard *Oversold Stock* (if oversold), Sale Voucher list |
| **Post the D.O.** | Day Book | Status *Posted*. No journal yet. | Dashboard → *Posted D.O.s · Awaiting Confirmation*. Year-end close is blocked until it is confirmed or unposted. |
| **Confirm the D.O.** | Dashboard | Journal **Buyer Dr / Sales Cr**. D.O. locked. Contract's issued bags go up. | Main Ledger, Trial Balance, Income Statement, Balance Sheet, Daily Sale Paper, Recovery Report, Dashboard sales / receivable cards, Contract Ledger (issued / remaining), *Pending DOs* list, Day Book (Posted = Y, **Mark work complete**) |
| **Mark work complete** / **Mark Lifted** | Day Book, or the Not Lifted list of the Stock Report | Goods leave the godown. Journal adds **COGS Dr / Inventory Cr** and, if the contract has a broker, **Brokerage Expense Dr / Broker Cr** | Stock Report and *Stock in Hand* card (bags out), Not Lifted lists (removed), Monthly Brokerage (new row), broker's Main Ledger (commission credit), Income Statement |
| **Save a Purchase Voucher** | Purchase Voucher | Saved, not posted. Its bags count in stock immediately. | Day Book (Post), Stock Report, Purchase Paper, Dashboard purchase / payable cards |
| **Post the Purchase Voucher** | Day Book | Journal **Inventory Dr / Supplier Cr** | Supplier's Main Ledger, Trial Balance, Balance Sheet; its cost is used for COGS on later D.O.s |
| **Save a Cash Receipt** | Cash Receipt | Saved (counts at once in the buyer's credit check and in the Recovery Report) | Day Book, Recovery Report, D.O. credit-limit check |
| **Post the Cash Receipt** | Day Book | Journal **Cash in Hand, Cheques on Hand or the chosen bank Dr / Buyer Cr** | Buyer's Main Ledger, the ledger of the cash, cheque or bank account, Cash Reconciliation, Asset Management, Trial Balance, Main Ledger (Cash Flow) |
| **Post a Cash Payment** | Day Book | Journal **Supplier/Broker Dr / Cash in Hand, Cheques on Hand or the chosen bank Cr** | Party's Main Ledger, the ledger of the cash, cheque or bank account, Cash Reconciliation, Asset Management, Trial Balance. Paid to a broker: Monthly Brokerage *Paid / Due* (oldest brokerage first) |
| **Add a bank** | **+** beside the bank box in Cash Payment / Receipt | A new account under *Cash & Bank* with the next free code | Bank list, party boxes, Chart of A/C, Main Ledger, Trial Balance, Asset Management |
| **Save or change the cash opening balance** | Cash Reconciliation | One opening journal against Owner Capital | Ledgers of Cash in Hand and Cheques on Hand, Trial Balance, Balance Sheet, Asset Management, the reconciliation log |
| **Save a reconciliation** | Cash Reconciliation | One line in the log. No account changes. | Reconciliation log |
| **Post a Journal Voucher** | Day Book | Moves the amount from the credit account to the debit account | Both accounts' ledgers, Trial Balance, statements |
| **Post Capital / Business Expense / Home Expense / Cash Detail** | Day Book | Their journals (see [section 20](#20-what-each-entry-posts-debit--credit)) | Ledgers, Trial Balance, Year-end Home Expense Statement |
| **Edit a posted entry** | Day Book → Edit, or the page's list | Its journal is re-written | Everywhere it appeared |
| **Unpost** or **Delete** an entry | Day Book | Its journal is removed | Disappears from ledgers and reports (stock and drafts follow the saved entry) |
| **Close the year** | Year-end Profit & Loss | Closing journal: profit or loss shared to partners and Retained Earnings. Period locked. | Partner accounts, Retained Earnings, Balance Sheet. No posting, edit or delete for dates in that period until it is reopened. |
| **Reopen the year** | Year-end Profit & Loss | Exact reversal journal, period unlocked | Everything back as before the close |

### Links between pages

| Click this | On | Goes to |
|---|---|---|
| **D.O. number** | Dashboard (*Awaiting Confirmation*) | That D.O. on the Sale Voucher page, read-only |
| **Confirm** / **Override & confirm** | Dashboard | Books the sale and stays on the Dashboard with a message |
| **D.O. to Confirm** card | Dashboard | The confirmation list, or the Day Book when nothing waits |
| Quick actions | Dashboard | Add Party, Purchase Voucher, Sale Voucher, Cash Payment, Cash Receipt, Day Book, Search Entries |
| **Confirm on Dashboard** | Day Book (posted D.O.) | Dashboard confirmation list |
| **Party name or code** (blue) | Every report | That party's Main Ledger |
| **Account name or code** (blue) | Trial Balance, Income Statement, Balance Sheet, Chart of A/C, Year-end statements | That account's own ledger. A group account shows all accounts under it. |
| **Voucher / D.O. number** (blue) | Every report and every ledger | The saved entry on its own page |
| **Edit** | Day Book | The record on its own page, opened for editing |
| **Delete** | Day Book | Deletes and stays in the Day Book |
| **Main Ledger** / **Brokerage Ledger** / **Trial Balance** | Parties list | That party's ledger / its B.&lt;name&gt; ledger / Trial Balance for that party only |
| **Show all accounts** | Trial Balance (party view) | Full Trial Balance |
| **Voucher / D.O.** or **Contract** number | Monthly Brokerage | That saved record, read-only on its page |
| **Invoice Name / Sold To** (blue) | Daily Sale Paper, Purchase Paper | That party's Main Ledger (an old name that is not a saved party filters the report instead) |
| **Invoice number** (blue) | Daily Sale Paper, Purchase Paper | The same report showing only that invoice |
| **Method** / **Not posted** (blue) | Cash Payment / Receipt Report | That cash, bank or cheque account's ledger / the Day Book, to post it |
| **Yarn quality or SKU** (blue) | Stock, Not Lifted, Sale / Purchase Paper, Recovery, Monthly Brokerage | Stock history of that quality: every purchase in, every D.O. out, running balance |
| **Sales / Purchases / Cash** amounts | Ledger Summary | Sale Paper / Purchase Paper for that party / their posted cash entries |
| **Transaction type** | Day Book | Same dates, only that type |
| **Date** | Main Ledger | Day Book for that date |
| **Party names, amounts, bags, Top 5 Buyers** | Dashboard | The party's ledger / the saved entry |
| **Broker name** | Monthly Brokerage | That broker's Main Ledger for the same dates |
| **Configure Chart of Accounts** | Year-end Profit & Loss | Chart of A/C |
| **Day Book** | Toolbar of every voucher, cash and expense page | Day Book showing only that page's unposted entries |
| **Stock Report** | Toolbar of Sale Voucher, Purchase Voucher, Yarn Quality | Stock Report |
| **Change filters** | Toolbar of a report you are viewing | The same report's filter form, with your choices kept |
| **Sale Voucher / D.O.** / **Purchase Voucher** | Toolbar of Sale Contract / Purchase Contract | The voucher page for that contract type |
| **+** inside a party box | Entry pages | Add Party / Account popup; the new one is selected in that box |
| **F8** / **↑** / **↓** | Every entry page | Previous saved records on the same page (read-only) |

---

## 3. Keyboard: works on every page

| Key | What it does |
|---|---|
| **Enter** | Moves to the next field on every form, also from Description, Narration, Notes, Remarks and Address. Enter on the **last field saves** the form (on a report it shows the report). In a search box (party, contract, account, yarn quality), Enter picks the highlighted match first, then moves on. |
| **↑ / ↓** | Inside a search box: move through the suggestions. |
| **Esc** | First press leaves the field / closes a dropdown. Pressing again (outside a field) goes back to the Dashboard (asks first if you have unsaved changes). |
| **Alt + key** | Opens a page directly. The key is shown next to each menu item (e.g. **Alt+U** = Sale Voucher). It works while the cursor is in a box too, and asks first if you have unsaved changes. The keys follow the menu order: **1 to 0**, then **Q to P**, **A to L**, then the bottom row (Z, X, C…). See [Top menu](#4-top-menu). |
| **F7** (or **Alt+Shift+7**) | Clears the form for a new entry. |
| **F8** (or **Alt+Shift+8**) | Shows your **last saved record** in the form, read-only, with a yellow bar: *"Previous record 1 of 34 · CP-0005 · date · party"*. |
| **F8 then ↑** | Older record. (F8 again also goes older.) |
| **F8 then ↓** | Newer record. **↓ past the newest record brings back the entry you were typing**, exactly as you left it. |
| **Shift + Enter** | Starts a **new line** in Description, Narration, Notes, Remarks, Terms and Address. The box grows while you type. |
| **F8 then Enter** | Opens the record you are viewing for **editing** (confirmed D.O.s stay locked). |
| **F8 then Esc** | Back to your own entry. |

**On a MacBook**: the top row is media keys by default (F7 = rewind, F8 = play), so macOS keeps those presses. Use one of these:

| Instead of | On a Mac press |
|---|---|
| **F7** | **⌥ Option + ⇧ Shift + 7**, or **fn + F7** |
| **F8** | **⌥ Option + ⇧ Shift + 8**, or **fn + F8** |
| **Alt + key** (page shortcuts) | **⌥ Option + key**, e.g. ⌥U = Sale Voucher |

The **Clear form** and **Previous record** buttons under the form do the same with a click, and the yellow bar has **Older / Newer / Edit / Back to my entry** buttons.

To use plain F7 / F8 on a Mac, turn on *System Settings → Keyboard → Keyboard Shortcuts → Function Keys → Use F1, F2, etc. keys as standard function keys*.

**Every dropdown is searchable** (on every page): click or Tab into it and the list opens below; **type** any part of the text (e.g. `cash rec`, `600`, `ban`) to filter; **↑/↓** to move, **Enter** or click to pick. Enter then moves on to the next field. Text that matches nothing is not accepted. When you leave the box it goes back to the last valid choice. Popups (Add Party, Help) always open in the middle of the screen.

F7 / F8 work on: Sale Contract, Sale Voucher, Purchase Contract, Purchase Voucher, Cash Payment, Cash Receipt, Journal Voucher, Cash Detail, Capital Tracking and Home Expenses. While you are viewing a previous record, **Save is blocked** so you cannot change an old voucher by mistake.

**Number fields**

- **Bags / quantity** on every page: whole numbers only (10, not 10.5). The `.` key is blocked in bag fields and the server rejects decimals too.
- **Money** (rate, amount, brokerage, tax %): at most **2 decimals**. Typing `12.345` becomes `12.34`.
- **Dates**: the year has 4 digits in every date box (2026, not 202600) and must be from 2000 to 2099; the server refuses any other year too.
- **Mouse wheel** never changes a number field: scrolling the page over a focused number field leaves its value alone.

---

## 4. Top menu

| Menu | Item | Shortcut | Section |
|---|---|---|---|
| **Accounts** | Cash Payment | Alt+1 | [14](#14-cash-payment-and-cash-receipt) |
| | Cash Receipt | Alt+2 | [14](#14-cash-payment-and-cash-receipt) |
| | Journal Voucher | Alt+3 | [15](#15-journal-voucher) |
| | Cash Reconciliation | Alt+= | [14](#cash-reconciliation) |
| | Year-end Statements (Trading, P&L, Business Expenses, Home Expense, Partners Distribution, Balance Sheet) | Alt+4 to Alt+9, in this order | [19](#19-year-end-profit--loss) |
| **Purchase** | Purchase Contract | Alt+0 | [12](#12-purchase-contract) |
| | Purchase Voucher | Alt+Q | [13](#13-purchase-voucher) |
| **Enter Expense** | Business Expense / Home Expenses | Alt+W / Alt+E | [16](#16-other-entry-pages) |
| | Expense Ledger | Alt+R | [18](#18-reports) |
| **ADD PARTY** | Parties page | Alt+T | [7](#7-parties-add-party) |
| **Sale** | Sale Contract | Alt+Y | [10](#10-sale-contract) |
| | Sale Voucher / D.O. | Alt+U | [11](#11-sale-voucher--do) |
| **Stock** | Stock Report | Alt+I | [18](#18-reports) |
| **Main Reports** | Income Statement | Alt+O | [18](#18-reports) |
| | Balance Sheet | Alt+P | |
| | Asset Management | Alt+A | |
| | Chart of A/C | Alt+S | [8](#8-chart-of-accounts) |
| | Yarn Quality / SKU | Alt+D | [9](#9-yarn-quality--sku) |
| | Index (Account Index) | Alt+F | [18](#18-reports) |
| | Trial Balance | Alt+G | |
| | Ledger Summary | Alt+H | |
| | Main Ledger | Alt+J | |
| | Main Ledger (Cash Flow) | Alt+K | |
| | Day Book | Alt+L | [17](#17-day-book) |
| | Year-end Profit & Loss | Alt+5 | [19](#19-year-end-profit--loss) |
| | Cash Payment Report / Cash Receipt Report | Alt+Z / Alt+X | |
| | Recovery Report | Alt+C | [18](#18-reports) |
| | Total Receivable / Total Payable | Alt+[ / Alt+] | [18](#18-reports) |
| | Monthly Brokerage | Alt+V | |
| | Daily Sale Paper | Alt+B | |
| | Purchase Paper | Alt+N | |
| | Not Lifted D.O.'s (Set) | Alt+M | |
| | Stock Not Lifted | Alt+, | |
| | Invoice Report | Alt+- | [18](#18-reports) |
| *Not in a menu* | Cash Detail / Capital Tracking / Search Entries | Alt+. / Alt+/ / Alt+; | [16](#16-other-entry-pages) |

---

## 5. Page toolbar (under the menu)

One slim row of buttons on every page. Undo, Redo, Previous, Next and Help are icons; hover to see the name. Each page shows the buttons it needs. **A grey button has nothing to do right now** (for example Undo before anything is typed).

| Page | Buttons |
|---|---|
| Every entry page (contracts, vouchers, cash, journal, cash detail, capital, home expenses) | New, Save, Clear, Cancel, Delete · Undo, Redo · Previous, Next, Edit · Saved list |
| Cash Payment / Receipt | the same, plus Add line |
| Vouchers, cash and expense pages | plus Day Book |
| Sale / Purchase Voucher | plus Stock Report |
| Sale / Purchase Contract | plus a link to its voucher page |
| Parties | New, Save, Clear, Cancel, Delete · Undo, Redo · Previous, Next (step through the list) · Saved list |
| Yarn Quality / SKU | New, Save, Clear · Undo, Redo · Saved list · Stock Report |
| Cash Reconciliation | Save · Saved list (the log) |
| Reports and Year-end | Back, Refresh · Show report, Reset filters · Change filters |
| Dashboard | Refresh |
| Every page (right side) | **Print**, **Download PDF**, **Export CSV**, Help |

| Button | What it does |
|---|---|
| **New** | Starts a new entry (same as F7). |
| **Save / Update** | Saves the form. Reads **Update** when a saved record is open for editing. Blocked while you only view an old record. |
| **Clear** | Empties what you typed. Undo brings it back. |
| **Cancel** | While viewing or editing a saved record: leaves it without changing it. |
| **Delete** | Deletes the saved record that is open, after asking. |
| **Undo** (Ctrl+Z) / **Redo** (Ctrl+Y) | Steps back / forward through your changes in the form, including party, contract and payment lines, and also after New, Clear or Cancel. Works until the form is saved or the page is left: it does not undo a saved entry. |
| **Previous** (F8) / **Next** | Shows older / newer saved records, read-only. Next past the newest returns to your entry. |
| **Edit** | Opens the record you are viewing for editing. Grey for a confirmed D.O. |
| **Saved list** | Goes to the list and its search box. |
| **Back** / **Refresh** | Previous page / latest figures. |
| **Reset filters** / **Change filters** | Removes all filters / returns to the filter form with your choices kept. |
| **Print** (Ctrl+P) | Prints a clean A4 paper, not the website page, without the browser's own date and title lines. On a form: what you typed, or the saved record that is open (Sale Voucher: the D.O. with Party and Office copy; Purchase Voucher: the Godown Inward slip). On a report: title, dates and filters, totals and the table; wide reports turn to landscape and long ones get page numbers. The content starts at the top of the paper with equal space left and right. **Party A/C codes are not printed** on receipts, payments, vouchers, contracts, the parties list or party reports; they stay on the screen and in the CSV. Chart of Accounts, Trial Balance and the financial statements still print their account codes. |
| **Download PDF** | Saves exactly the same paper as a PDF file (e.g. `purchase-contract-pc-0001.pdf`), without opening the print window. |
| **Export CSV** | Downloads the same data for Excel: title, dates, totals, then the table. Amounts are plain numbers, dates read like 28-Dec-2026, and a Dr/Cr balance gets its own Dr/Cr column. |

### Searching the saved list (below every form)

Every entry page has the same search bar above its saved list. It filters **while you type** and never reloads the page, so a half-typed entry stays in the form.

| Box | What it does |
|---|---|
| **Search** | Finds any text in the row: party / broker name, voucher, contract or D.O. number, yarn, SKU, remarks, amount. Several words can be in any order (`ahmad 30s`). |
| **From date / To date** | Shows only entries between these dates (both included). One of them alone also works. |
| **Clear** | Shows everything again. |

The line under it shows how many entries match and their total. **Export CSV** downloads only the rows you see. Parties (name, phone, city, code) and Yarn Quality (name, SKU) have the Search box without dates.

The toolbar never posts, unposts, confirms or deletes from a list: those buttons stay on their own row.

The footer line under each page repeats the shortcuts for that page.

---

## 6. Dashboard

Opens at `/`. Choose **Today / This month / This year** to change the cards' period.

**Cards** (near the bottom of the page, just above Payments Due, At a Glance and Notes & Reminders)

| Card | Shows | Click |
|---|---|---|
| Total Sales | Confirmed sale vouchers | |
| Total Purchase | Purchase vouchers | |
| Net Profit / Loss | Sales minus purchases | |
| Stock in Hand | Bags in the godown (purchases in, completed D.O.s out) | |
| Cash Balance | Cash in minus cash out | |
| Receivable / Payable | Owed by buyers / to suppliers | |
| **D.O. to Confirm** | Number of **posted** D.O.s waiting for confirmation, plus how many are still **unposted in the Day Book** | Jumps to the confirmation list (or to the Day Book when nothing waits) |

**Sections**

- **Posted D.O.s · Awaiting Confirmation** (full width, at the top of the Dashboard; shown only while a posted D.O. is waiting): one row per posted D.O.
  - **D.O. number** link: opens that D.O. read-only on the Sale Voucher page.
  - **Confirm** button: runs the checks and books the sale. Success shows a green message at the top.
  - **Edit** button (beside Confirm): opens the D.O. on the Sale Voucher page ready to change. After saving, it stays posted and is still waiting on the Dashboard.
  - **Delete** button (beside Edit): asks first, then deletes the D.O. and returns to the Dashboard; its reserved bags are free again. After Confirm the D.O. is locked, so Edit and Delete are gone.
  - Only Sale Vouchers / D.O.s come here. A Purchase Voucher is only posted in the Day Book; it needs no confirmation.
  - **Override PIN box** (appears only when the buyer would go over their credit limit): enter the `SALE_DO_OVERRIDE_PIN` and press **Override & confirm**. A wrong PIN is refused; the D.O. stays posted.
- **Day Book · Waiting to Post** (right below the D.O. confirmations): the same table as the Day Book, with every entry of every date that is not posted yet. **Post**, **Edit**, **Delete** and **Select all** work here too, without opening the Day Book. A posted D.O. moves up to *Awaiting Confirmation*; other posted entries leave the list. Only people who may see the Day Book see it.
- **Oversold Stock** (shown only when it happens): every quality sold above its purchased bags, with Purchased, Total Sold, **Sold from Stock** and **Oversold**. For example 50 purchased and 60 sold shows 50 from stock and 10 oversold. It counts all saved D.O.s and purchases of all dates and goes away when you purchase the missing bags. The *Stock in Hand* card shows the oversold bags too.
- **Pending DOs**: confirmed D.O.s whose work is not yet complete.
- **Quick actions**: Add Party, Purchase Voucher, Sale Voucher, Cash Payment, Cash Receipt, Day Book, Search Entries.
- Charts, Top 5 Buyers, Recent Transactions, Payments Due. **Sale vs Purchase**: sales blue, purchase orange. **Monthly Profit**: a green bar going up is profit, a red bar going down is loss. **Top 5 Buyers**: a ring with each buyer in their own colour, the rest together as *Other*, and the total sale in the middle; click a name for the ledger. Put the mouse on a chart for the full amount.
- **Stock by Type** (full width, under the charts): every yarn with bags in hand, with its bar, bags and share of the stock. On top are the total bags, the number of yarn varieties and how many are low. Under 20 bags a yarn is red and marked **Low Stock**. Type a code or name in the search box, or sort from highest, from lowest or by yarn code. A yarn with no bags left is not in the list.

---

## 7. Parties (Add Party)

One place to open **any account**: Buyers, Suppliers and Brokers, and also capital, loan, expense, asset, bank, income or partner accounts. Pick the **header** the account goes under and the system does the rest: it sets the type and fills the header's next free code.

| Under header (type its code or name) | What is opened |
|---|---|
| **5000 Brokers** | A Broker, next code from 5001 |
| **6000 Suppliers** | A Supplier, next code from 6001 |
| **17000 Other Receivable** (type `buyer` too) | A Buyer, next code from 17001 |
| **20000 Brokery Khata** | The brokerage account **B.&lt;name&gt;**, code given automatically from 20001 |
| **Any other header** (1000 Capital, 2000 Long term liability, 9000 Cash & Bank, 18000 Administrative Exp Office…) | An ordinary account under it with its next code, e.g. 1006, 2002, 18006. Only Name and code are needed. |
| **22000 Partner Current Accounts** | A partner account; also asks for **Profit Share %** |

The box finds **everything in the Chart of Accounts**: type `capital`, `loan`, `expense`, `rent` or a code like `18003`. If you pick an account (e.g. *18003 Rent and Utilities*), its header is chosen, so the new account goes beside it.
Accounts that are not parties are not shown in *Saved Parties*: after saving, the message links to their ledger and to the Chart of A/C, where they are edited. Give them an opening balance with a Journal Voucher.

**A/C Code** lists the free codes with their header name (`6008 · Suppliers`): the chosen header's next 3 codes first, then the next free code of every other header, then the rest. Type a code or a header name to search. Picking a code of another header changes **Under header** to match. On the Supplier, Broker or Buyer tab the header is already chosen. The header and code of a saved party cannot be changed.

**Fields**: Name\*, Under header\*, A/C Code\* (free codes of every header), Phone, City, Address, Opening Balance, Credit Limit (0 = no limit), Set as Broker, Notes.

| Button / link | What it does |
|---|---|
| **Save Party / Update Party** | Saves. Creates the party's ledger account automatically. An **opening balance** is posted as a journal (Buyer: positive = they owe you; Supplier / Broker: positive = you owe them), so it shows in the ledger and trial balance. Changing it later updates that journal. |
| **New** | Clears the form. |
| **Delete** | Deletes a party with no history. A party with history is **deactivated** instead, so its ledger is kept. |
| **Set as Broker** | Gives the party a **separate brokerage account** named **B.&lt;name&gt;** (e.g. *B.Ali*) under **20000 Brokery Khata** (codes from 20001). Ali keeps his normal account too. |
| **Main Ledger** link | Ali's ledger (main account + brokerage account together). |
| **Brokerage Ledger** link | Only B.Ali's brokerage account. |
| **Trial Balance** link | Trial balance filtered to this party's accounts. |
| Type tabs / search | Filter the list by Buyer, Supplier, Broker or text. |

**Adding a party from any entry page (the + button)**: on Sale Contract, Sale Voucher, Purchase Contract, Purchase Voucher, Cash Payment, Cash Receipt, Cash Detail and Capital Tracking, type a name or A/C code in any party box (Buyer, Supplier, Broker, Party, Invoice Name, Sold To). **Every party box finds every party**: search by name, by A/C code, or by type (`supplier`, `broker`, `buyer`). The box's own type is listed first, but you can pick any, e.g. buy from a party saved as a Buyer; everything then goes to that party's one ledger.

**Party boxes find every account too, not only parties.** Type `loan`, `capital`, `expense`, `asset`, `rent` or a code like `18003`, and pick e.g. *Long-Term Loans* or *Rent and Utilities*. The entry then posts straight to that account and shows in its ledger. Group headings, the year-end accounts (Trading, Profit & Loss, Retained Earnings…) and inactive accounts are not offered, and the same account cannot be on both sides (e.g. cash paid to *Cash in Hand*). Such accounts are not contacts, so they do not appear on the Parties page.

**To add something new**, just type its name. A **+** button appears inside the box unless that exact name is already saved (so `mill` can be added even when *Pak Fiber Mills* exists). Click it:

- The popup shows the name (editable) and an **A/C Code** list with free codes of **every kind**: `6007 · Supplier`, `17014 · Buyer`, `5006 · Broker`, and also `2002 · Loan / Liability`, `1006 · Capital`, `18006 · Expense`, assets, income… Type a code or a kind (`loan`, `expense`) to search it. **The code you pick decides what kind of account it is.** Press **Add**. (Partner accounts need a profit share, so add those in the Chart of Accounts.)
- **Broker box with `b.ali`**: the popup opens the brokerage account **B.Ali** (code from 20001), whether or not a party Ali exists. Pressing Enter on `b.ali` does the same without the popup.
- The new party or account is selected in the box straight away.

**`b.` shortcut**: type **`b.ali`** in the Name field and press Enter/Save. This opens the brokerage account **B.Ali**. No code needs choosing, and **a party called Ali is not required**: if there is one, B.Ali is linked to him; if there is none, B.Ali is opened on its own with the phone, city, opening balance etc. you typed. When Ali is added later, his new account takes over the existing B.Ali, so there are never two.

---

## 8. Chart of Accounts

Main Reports → Chart of A/C (Alt+S).

The chart is one list from the lowest code to the highest: **Code, Account, What it is for** (a 3-4 word explanation).

### How the numbers work

- Every **group** has its own full thousand: 9000 Cash & Bank, 15000 Sales, 18000 Office expenses.
- Accounts inside a group count up from there: 9001 Cash in Hand, 9002 Cash at Bank, 9003 Cheques on Hand.
- One group holds **999 accounts** (18001–18999).
- **When a group is full, it continues by itself** in the next free thousand after the whole chart. Example: the chart ends at 22000 and Buyers (17001–17999) are full, so the next buyer gets **23001**, then 23002, and so on. They are still Buyers under 17000 and total together. The chart shows them under **23000, "Continued from 17000"**.
- If a second group also fills up, it gets the thousand after that (24000). Two groups never share a thousand.
- A used number is never given to another account.

### Buttons and fields

- **Change range**: enter a start and end code to preview / print a part of the chart.
- **Add Account**: choose the parent and the category, normal balance and next free code are filled for you. Leave the code empty to use that number. With no parent, a new group is made on the next free thousand. A code outside its group is refused, and the message shows the next free one.
- **What it is for**: the 3-4 word explanation shown beside the name.
- **Party type + code range**: makes the group hold Buyers, Suppliers, Brokers or **Brokerage** (B.&lt;name&gt; accounts). Party accounts are created from Add Party, not here.
- **Posting role**: tells the system which account to use automatically (Cash in Hand, Sales Revenue, Inventory, Brokerage Expense, Home Expenses, Retained Earnings, Trading A/C, etc.).
- **Partner settings**: profit-share % or fixed amount for partner accounts under *22000 Partner Current Accounts* (used at year end).
- Only **leaf** (bottom-level, active) accounts receive postings; group accounts only total their children. A group that already has entries posted directly to it cannot get accounts under it.
- Every dropdown here is searchable: type to filter.

There is **one sales account**, 15001 Sales Revenue under 15000 Sales. Every sale voucher posts there.

### Groups that hold parties

| Code | Name | Holds |
|---|---|---|
| 5000 | Brokers | Outside brokers (from 5001) |
| 6000 | Suppliers | All suppliers, cotton and PC mills (from 6001) |
| 17000 | Other Receivable (Suspense A/C) | Buyers (from 17001) |
| 20000 | Brokery Khata (Total) | Brokerage accounts B.&lt;name&gt; (from 20001) |

---

## 9. Yarn Quality / SKU

Main Reports → Yarn Quality / SKU.

- Every yarn quality has **one 4-digit SKU** (e.g. `1007`), and every SKU has one quality.
- **Add / Update** a quality here, or let the entry pages create it: when you type a **new** quality name in any voucher or contract and save, it is created automatically. If you leave the SKU empty it takes the **first free SKU from 1000 up** (1000 and 1001 used, 1002 free: it takes 1002). If you type a SKU, yours is used. On the Sale and Purchase Contract both boxes are required, so a new name fills its next free SKU while you type.
- **+ button**: on the vouchers, contracts and Stock / Inventory, a name or SKU that is not saved yet shows a **+** in its box. Click it and a popup opens in the middle of the page with the name and the next free SKU filled in. Press **Add** (or Enter): the quality is saved and chosen in the form. A name or SKU that already exists is refused. The user needs the *Add* right on Yarn Quality / SKU.
- **Your own SKU**: the next free SKU is filled in automatically here and in the + popup. To use your own, clear it and type. While you type, the SKUs already used are listed (type `100` to see 1000, 1001… with their quality), and a full SKU says **is free** or **is already used by …**. The same SKU or the same name can never be saved twice, also when you change a saved one.
- On every entry page the **Yarn SKU** and **Yarn Quality** boxes work as a pair:
  - Type part of a code or a name and a dropdown shows matches as `SKU · Name`.
  - Typing a full SKU fills the quality; typing a full quality name fills the SKU.
  - Capital letters and extra spaces don't matter ("30/1  COTTON" = "30/1 Cotton").
- Renaming a quality here updates all saved entries that use its SKU.

---

## 10. Sale Contract

Sale → Sale Contract (Alt+Y). A promise to sell bags to a buyer. **No accounting entry**: it only reserves quantity and carries the brokerage rate.

**Fields**: Contract # (automatic, SC-0001…), Date\*, Due Date, Buyer\*, Broker, Brokerage (Rs per bag), Delivery Schedule, Invoice Name, Description Address, Yarn SKU\*, Yarn Quality\*, Qty Narration (optional), Qty (bags)\*, Ex-Rate\*, Tax %, Contract Amount (automatic), Other Terms.

| Button | What it does |
|---|---|
| **Save Contract / Update Contract** | Saves. Total = bags × rate (+ tax %). |
| **New Contract / New** | Clears the form (same as F7). |
| **Delete Contract** | Only when no D.O. has been issued against it. |
| **Edit** (list) | Loads the contract. Bags cannot go below what is already issued. |
| **Contract Ledger** list | Shows contract bags, **issued D.O.** bags, **remaining** bags and Open / Complete. |
| Buyer box | Type a name or code. A new buyer? Click the **+** in the box (pick a code in the popup). |
| Broker box | Type a broker name/code, or **`b.ali`** to use (or create) Ali's brokerage account. A new broker? Click **+** (pick a code in the popup). |
| **Sale Voucher / D.O.** / **Saved list** (toolbar) | Sale Voucher page / go to the contract list. |

---

## 11. Sale Voucher / D.O.

Sale → Sale Voucher / D.O. (Alt+U).

**Fields**: Voucher # and D.O. # (automatic), Date\*, Buyer\*, Contract # (optional), Broker (optional), Brokerage Rs per bag (optional), Invoice Name, Invoice Number, Invoice Sold To, Due Date (optional), Remarks, Yarn SKU, Yarn Quality, Qty (bags)\*, Rate\*, Tax % (optional), Amount (automatic).

- **Broker**: with a contract, the broker and brokerage rate come from the contract and are locked. Without a contract, pick the broker yourself (name, code or `b.ali`; **+** adds a new one) and type the brokerage per bag. A rate without a broker is refused.
- **Tax %** is optional. Blank = no tax. With tax, Amount = bags × rate + tax; the tax goes to *Sales Tax Payable*, not to sales. A contract's tax % is filled in for you and can be changed.
- **Invoice Name / Sold To** are parties: search any party by name, A/C code or type, or press **+** to add a new one. Both are optional. 
  - **Invoice Name** is a reference only: it never changes a khata. The invoice also appears under that party's Main Ledger.
  - **Invoice Sold To** acts as the **supplier** of this sale: when the D.O. is confirmed, the **Buyer is debited** and the **Sold To party is credited** with the full amount. The bags go straight from that party to the buyer, so they do not leave your stock and no sale or profit is booked. It must be a saved party and cannot be the buyer.
- **Due Date** (optional) is the date the buyer should pay. It shows in the saved list, Dashboard, Day Book, Main Ledger, Daily Sale Paper and Recovery Report, but it is **not printed** on the D.O. Without it, the invoice is due on its own date.
- **Credit limit**: for a buyer with a limit, a line shows the limit, the balance now, the balance with this voucher and what is left. It turns red above the limit. The D.O. can still be saved, but the Dashboard will not confirm it until the buyer pays, the limit is raised in Add Party, or the override PIN is entered. The balance is the buyer's whole ledger balance, less cash receipts not posted yet.
- **Remarks** print on the D.O. directly below the party's address.
- **Choosing a contract** fills buyer, quality, SKU, rate and tax, and **locks** buyer and quality to the contract. Bags cannot exceed what remains on the contract.
- **Contract bags**: *Qty* is filled with the bags still left to send, and a line below the fields shows *Contract 35 · Sent 5 · Left to send 30*, saved D.O.s that are not confirmed yet, and what will be left after this D.O. It turns red if you type more than what is left.
- **Without a contract** (the contract is optional): leave the box empty and press Enter to skip it, or pick **No contract** at the top of its list. Then type buyer, quality, bags and rate yourself. Typing in the contract box never clears what you already entered. Picking **No contract** after a contract was chosen clears and unlocks the contract's fields.
- **More bags than in stock** can be sold. After saving, a yellow message tells you how many bags are oversold, and the Dashboard lists them under *Oversold Stock*.

| Button | What it does |
|---|---|
| **Save Voucher** | Saves a **Draft** (see [the D.O. life cycle](#2-how-everything-connects)). |
| **New** | Clears the form. |
| **Delete Voucher** | Only before it is confirmed. |
| **Print** (toolbar or list) | Prints the D.O. with a **Party copy** and an **Office copy** (quantity in words, half quantity). |
| **Edit** (list) | Only before confirmation; confirmed rows show **Locked**. |
| Buyer box (no contract) | Type a name or code; a new buyer? Click **+** in the box. Locked when a contract is chosen. |
| Status column | Draft · post in Day Book → Posted · confirm on Dashboard → Confirmed → Work complete |

---

## 12. Purchase Contract

Purchase → Purchase Contract (Alt+0). An agreement with a supplier. **No accounting entry.**

The page looks and works like the Sale Contract.

**Fields**: Contract # (automatic, PC-0001…), Date\*, Supplier\*, Broker, Yarn SKU\*, Yarn Quality\*, Contract Description (optional), Qty (bags)\*, Rate / Bag\*, Notes / Terms, Contract Amount (automatic).

| Button | What it does |
|---|---|
| **Save / Update Contract** | Saves. |
| **New** | Clears the form. |
| **Delete Contract** / **Edit** (list) | Removes / loads a contract. |
| **Contract Ledger** list | Shows contract bags, bags **received** on its Purchase Vouchers, **remaining** bags and Open / Complete. |
| Supplier box | Type a name or code. A new supplier? Click the **+** in the box (pick a code in the popup). |
| Broker box | Supports **`b.ali`** and the **+**, like the Sale Contract. |

---

## 13. Purchase Voucher

Purchase → Purchase Voucher (Alt+Q). Goods received from a supplier.

**Fields**: Voucher # (automatic), Invoice Date\*, Supplier\*, Purchase Contract (optional), Contract Date / Qty / Amount (read-only, from contract), Broker (optional), Invoice Number, Invoice Name, Invoice Sold To, Yarn SKU, Yarn Quality, Received Quantity\*, Rate per Unit\*, Tax % (optional), Amount (automatic), Contract Notes / Terms.

- **Choosing a contract** fills supplier, quality, rate and terms and locks them; the contract's broker and description are carried automatically.
- **Contract bags**: *Received Quantity* is filled with the bags still left to receive, and a line below the fields shows *Contract · Received · Left to receive* and what will be left after this voucher. It turns red if you go over the contract; this is a warning, it does not stop the save.
- **Without a contract** (the contract is optional): leave the box empty and press Enter to skip it, or pick **No contract** at the top of its list, then enter supplier, quality, bags and rate yourself. Typing in the contract box never clears what you already entered.
- **Supplier** is required. A contract fills it for you.
- The description is taken automatically from the yarn quality.
- **Broker**: with a contract it comes from the contract and is locked; without one, pick it yourself (or leave it blank). It is shown in the Purchase Paper; purchases do not post brokerage.
- **Tax %** is optional. With tax, Amount = quantity × rate + tax, and the tax goes to *Tax Receivables*, not to stock cost.
- **Invoice Name / Sold To** are parties, chosen the same way as on the Sale Voucher. 
  - **Invoice Name** is a reference only: it never changes a khata.
  - **Invoice Sold To** is the party that **buys** these bags: when the voucher is posted, the **Sold To party is debited** and the **Supplier is credited** with the full amount. The bags go straight from the supplier to that party, so they do not enter your stock and no sale or profit is booked. It must be a saved party and cannot be the supplier.
- **Supplier box**: a new supplier? Click the **+** in the box.

| Button | What it does |
|---|---|
| **Save Inward / Save Purchase Voucher** | Saves (not posted yet). |
| **New** | Clears the form. |
| **Delete Voucher**, **Edit** (list) | Remove / load a voucher. |
| **Print** | Prints the **GODOWN INWARD** slip. |

---

## 14. Cash Payment and Cash Receipt

Accounts → Cash Payment (Alt+1) / Cash Receipt (Alt+2).

- **Cash Payment**: money you **pay** to a **supplier or broker**.
- **Cash Receipt**: money you **receive** from a **buyer**. The party is shown by name only, without its A/C code; typing the code still finds it.

**Fields**: Voucher No (automatic, CP-/CR-…), Date\*, Party\*, Remarks, and one or more lines of **Payment Method** + **Amount**.

| Method | What it asks | Account it moves |
|---|---|---|
| **Cash** | Nothing more | 9001 Cash in Hand |
| **Cheque** | **Cheque No.\*** | 9003 Cheques on Hand: the cheques you are holding |
| **Bank** | **Bank name\***. Type to search. **+** adds a new bank: its name, and an A/C code that is filled in for you (you can type your own 9000-range code). | The ledger of that bank |

Every bank has its own ledger, so HBL and Meezan are never mixed. The bank or the cheque number is shown in the saved list, the print, the ledger text and the cash reports.

- **Putting a customer's cheque in the bank:** make a **Cash Payment**, choose the **bank as the Party** and **Cheque** as the method. The cheque leaves Cheques on Hand and the bank goes up. Cash put in the bank is the same with method **Cash**.
- **Giving a customer's cheque to a supplier:** Cash Payment to the supplier with method **Cheque**.
- **A cheque from your own cheque book** is money from your bank: choose **Bank**, not Cheque. It was never a cheque in your hand.
- Old Bank lines without a bank name belong to *Cash at Bank*. An old Bank line that has a cheque number keeps it.

The blue boxes show the automatic posting: Cash Payment = **Dr Party, Cr Cash / Cheques / Bank**; Cash Receipt = **Dr Cash / Cheques / Bank, Cr Party**.

| Button | What it does |
|---|---|
| **+ Add Payment / Receipt Method** | Adds a line (e.g. part Bank, part Cash). A voucher can use several banks. **×** removes a line. |
| **+** in the Party box | Adds a new party or account (loan, capital, expense…) on the spot; the code you pick decides the kind. See [section 7](#7-parties-add-party). |
| **+** beside the bank box | Adds a new bank. The same name cannot be added twice. Needs *Add Party → Add*. |
| **Save Voucher / Update Voucher** | Saves every line as one voucher. |
| **New** | Clears the form. |
| **Delete Voucher** / **Delete** (list) | Deletes the **whole voucher** (all lines). |
| **Edit** (list) | Loads the voucher with all its lines. |

Enter order: Date → Party → Remarks → Method → Bank or Cheque No. → Amount → (next line…) → Enter on the last amount saves.

### Cash Reconciliation

Accounts → Cash Reconciliation (Alt+=). Checks the **cash in your hand** and the **cheques in your hand** with the books, each alone and as a total. Banks are not part of it.

1. **First time: opening balance.** Type the cash and the cheques you had at the **start** of a date, before that day's entries. The books then start from these amounts: the difference with what the books had before goes against Owner Capital, the same as a party's opening balance. **Change opening balance** corrects it later; the old one stays in the log.
2. **Reconcile whenever you want.** Choose the date, type the cash and the total of the cheques you counted. The **Total** box adds both and compares it too. Or choose **Total only** on top and type one amount for cash and cheques together; the log then has only the total line. The page remembers which way you used last. Beside each amount you see at once **Same**, **Short Rs …** or **Extra Rs …**. Add remarks and save.
3. **The log** remembers every time: date, when it was saved, by whom, and one line each for cash, cheques and the total: amount in the books, amount counted, result and remarks. Lines cannot be edited or deleted. Search, dates, print, PDF and CSV work on it.

- Only **posted** entries are in the books. A yellow line tells how many cash entries are not posted yet and opens the Day Book.
- **A difference is only written in the log; it changes no account.** Find and correct the wrong entry, or pass a Journal Voucher.
- The amount in each log line is what the books said at that moment. It does not change when entries are edited later.

---

## 15. Journal Voucher

Accounts → Journal Voucher (Alt+3). For adjustments that are not cash, purchase or sale.

**Fields**: Date\*, Reference, Narration\*, **Debit Account\***, **Credit Account\***, Amount\*, Notes.

- **Debit / Credit Account** are search boxes: type a code (`9001`) or a name (`sales rev`), pick with ↑/↓ + Enter or click. Party ledgers are in the list too (e.g. `17013 · Ahmad`). Text that is not an account is refused, and both sides cannot be the same account.
- A JV has **no party, quantity or yarn fields**: it only moves the amount from the credit account to the debit account.

| Button | What it does |
|---|---|
| **Save / Update** | Saves (not posted yet). |
| **New** | Clears the form. |
| **Delete**, **Edit** (list) | Remove / load a JV. The list shows Debit A/C and Credit A/C. |

---

## 16. Other entry pages

| Page | Use | Posts as |
|---|---|---|
| **Cash Detail** (Alt+.) | Small cash movements. Entry Type decides the posting: Cash In / Receipt, Cash Out / Payment, Deposit (cash → bank), Withdrawal (bank → cash), Income, Expense, Home Expense, Asset. | See [section 20](#20-what-each-entry-posts-debit--credit) |
| **Business Expense** (Expense menu) | Shop and office spending paid from cash. Same fields as Home Expenses: Date, Expense Name, Amount, Note. | Dr Operating Expenses / Cr Cash |
| **Capital Tracking** (Alt+/) | Owner puts money into the business. | Dr Cash / Cr Owner Capital |
| **Home Expenses** (Alt+E) | Household spending paid from business cash. Fields: Date, Expense Name, Amount, Note. | Dr Home Expenses / Cr Cash. Deducted from profit before partner distribution. |

Each has **Save**, **New**, **Delete** and **Edit** in the list, the same as the other pages.

| Page | Use |
|---|---|
| **Searching Program** (Dashboard → Search Entries, or Alt+;) | One search across cash, journal, expenses, contracts and vouchers: type a voucher / D.O. / reference number, party, broker, yarn quality or note. |
| **Stock / Inventory** | Manual stock entries with yarn quality / SKU and whole-number bags. |

---

## 17. Day Book

Main Reports → Day Book (Alt+L). **The control room: nothing reaches the books until it is posted here.**

**Parameters**: From / To date, Transaction type (or all), Voucher # from–to, Posted (N = not posted, Y = posted). Press **Preview Day Book**.

Every saved entry comes here for approval: cash, journal vouchers, capital, business and home expenses, contracts and vouchers. The dates start at the **oldest waiting entry**, so nothing old is missed. If you choose other filters, a yellow line says how many entries are still waiting outside them, with **Show all waiting**.

**Many entries at once**: tick the rows you want, or press **Select all**, then use the buttons above the table. They show how many ticked entries they will change.

| Button | What it does |
|---|---|
| **Select all / Clear selection** | Ticks or unticks every row (the box in the table heading does the same). The count and total amount show beside it. |
| **Post selected** | Approves them all. D.O.s then wait on the Dashboard for confirmation, as usual. |
| **Unpost selected** | (Posted = Y) Takes them back out of the books. Asks first. |
| **Mark work complete** | (Posted = Y) For confirmed D.O.s only. Asks first. |
| **Delete selected** | Asks first. Cash vouchers are deleted whole. |

If one entry cannot be changed, it is named in red and all the others still go through.

**Posted column**

| Entry | Buttons |
|---|---|
| Normal entries (purchase, cash, JV, expenses…) | **Post** (creates the journal) / **Unpost** (removes the journal) |
| D.O. / sale voucher, Draft | **Post** → it moves to the Dashboard for confirmation |
| D.O., Posted | **Confirm on Dashboard** link, **Unpost** |
| D.O., Confirmed | **Mark work complete** (books stock out + broker commission) |
| D.O., Work complete | shows *Work complete* |

**Actions column**

| Button | What it does |
|---|---|
| **Voucher #** and **Party** (blue links in the row) | Voucher # opens the saved entry on its own page; Party opens their ledger. |
| **Edit** | Opens the record on its page ready to edit. If it was already posted, its journal is updated when you save. |
| **Delete** | Asks first, then deletes and returns to the Day Book. For a cash voucher it deletes the **whole voucher**. Its journal is removed too. |
| **Locked** | Shown instead of Edit/Delete for confirmed D.O.s. |

Errors (for example *"Choose Cash, Cheque or Bank before posting"*) appear in red at the top.

---

## 18. Reports

All money reports read the **posted journals**, so they always agree with each other.

**Blue text is a link** in every report: click a party or account to open its ledger, then click a voucher in the ledger to open the original entry. Use the browser's Back button to return. Links print as normal text.

Every page of every print and PDF carries **Software by BroshTech +92 300 3662818** in the top left corner. The top right corner has the date of printing (*Printed on …*); on a report, its dates (*From … to …*) are above it.

| Report | What it shows / buttons |
|---|---|
| **Main Ledger** (Alt+J) | Choose an account and dates → statement with Debit, Credit and running Balance (Dr/Cr). The box lists **every party and every chart account**: type `expense`, `loan`, `capital`, a name or a code. A *whole group* line (e.g. *Administrative Exp Office*) shows all accounts under it together. Choosing a party shows its **main account and its B.&lt;name&gt; brokerage account together**, with an *Account* column saying which one each line belongs to. Opening balance = everything before the start date. Below the ledger, *Invoices in the name of …* lists posted purchases and confirmed sales where this party is the Invoice Name but another party owes the money; it never changes the balance. (Invoice Sold To amounts are real debit / credit lines in the ledger above.) A party used as Invoice Name or Sold To has a second choice in the box, e.g. *Hassan - Invoice*: it shows **only the invoices** in that name in one table (used as Invoice Name or Sold To, invoice #, supplier / buyer, yarn, bags, rate, amount, debit, credit, balance), without cash, brokerage or other entries. An invoice another party owes shows its amount but leaves Debit and Credit empty. *Hassan* alone shows the normal full ledger. **Print / PDF** and **Change filters** are in the toolbar. |
| **Main Ledger (Cash Flow)** (Alt+K) | Same, but only cash lines. |
| **Expense Ledger** (Expense menu) | Every business and home expense line by line, with Debit, Credit and a running total. Choose **one expense account** or **All expenses**, and the dates (default: this year). *All expenses* also lists the total of each expense at the bottom. Click a voucher to open the saved entry, or an expense name to see only that one. New expense accounts from the Chart of Accounts appear by themselves. Only posted entries are counted. |
| **Trial Balance** (Alt+G) | Every account's debit/credit balance; totals must match (*Difference 0*). Accounts are listed under their **header** (e.g. *18000 Administrative Exp Office*, then its accounts). In **Account or header**, type a code or a name: an account shows only itself, a header shows every account under it, with a **Net balance**. **See all entries** opens the ledger behind it; so does clicking any code or name. Opened from a party's link it shows **only that party** (main + brokerage) with a **Net balance**; **Show all accounts** returns to the full report. |
| **Ledger Summary** (Alt+H) | Per party: sales, purchases, cash in/out for the dates, and the balance. |
| **Account Index** (Alt+F) | Party list with phone, city, opening and current balance. |
| **Income Statement** (Alt+O) | Income vs expenses → net profit for the dates. |
| **Balance Sheet** (Alt+P) | Assets, liabilities, equity (including accumulated profit) and the balance difference. |
| **Asset Management** (Alt+A) | Every asset account with its balance as on a date. The boxes on top show **Cash in Hand**, **Cheques on Hand**, all **Banks** together, other assets and the total. Click an account for its ledger. |
| **Stock Report** (Alt+I) | Per quality/SKU for a **From – To** range: **Opening, Bags In, Bags Out, In Stock**, bags not lifted, and optional average rate (without tax). Filters: From, To, Yarn SKU or name, Lifted, Show Rate. **Search:** type a full SKU (`1001`) to see only that quality with its in/out history, or a part (`100`, `panda`) to list every SKU that starts with it and every name that contains it. A SKU that is not in stock shows nothing and says so. On the report itself, the **All / Lifted / Not Lifted** buttons switch between everything, qualities with bags that left the godown, and **only the D.O.s still to be lifted**, whatever their date up to the To date. |
| **Not Lifted D.O.'s (Set)** (Alt+M) / **Stock Not Lifted** (Alt+,) | Bags that have not been lifted yet, with the same SKU / name search. Each quality is listed **once**, with its number of parties and total bags. **Click the SKU or the name** to open the history of that quality. **Click the bags** to open a box with every party that must lift them: D.O., date, contract, bags and status. **Mark Lifted** beside a confirmed D.O. does the same as *Mark work complete* in the Day Book: the bags leave the stock (asks first; cannot be undone; needs Edit on *Day Book*). A D.O. that is not posted or confirmed yet shows **Post first** or **Confirm first**. |
| **Daily Sale Paper** (Alt+B) / **Purchase Paper** (Alt+N) | Confirmed sales / purchases for dates, filterable by quality, buyer/supplier, rate and **invoice** (name, number or sold to). Shows tax, broker, Invoice Name, Invoice # and Sold To. |
| **Invoice Report** (Alt+-) | Only the purchases and sales that have an Invoice Name, Invoice # or Invoice Sold To, with the **Supplier** (credited), the **Buyer** (debited), the broker, quality, bags, rate, tax, amount, and whether it is in the khata yet. *Our stock* means the bags came into or left your own godown. Buttons on top: **All / Sale Voucher / D.O. / Purchase Voucher**. Filters: From, To, Type and **Party** (finds that party as supplier, buyer, broker, Invoice Name or Sold To). |
| **Cash Payment Report** / **Cash Receipt Report** | Every payment / receipt line for the dates, with party, method (and the bank's name), cheque no., remarks and status, a total per method and per bank, and a grand total. Filters: From, To, party, method, posted, and a search on voucher, cheque no. or remarks. |
| **Recovery Report** (Alt+C) | Buyers' unpaid confirmed sales as on a date (receipts applied oldest first). Filter: overdue only / all outstanding. The boxes on top also show **Total Receivable** (all parties who owe us) and **Total Payable** (all parties we owe) on that date, taken from the party ledgers, so they match the Ledger Summary. Every buyer has a total row, and the last row totals all bags, invoices and amounts to recover. |
| **Total Receivable** (Alt+[) / **Total Payable** (Alt+]) | Every party that owes us / every party we owe on a date, with A/C code, phone, city and balance, and the grand total. Click a party to open its ledger. |
| **Monthly Brokerage** (Alt+V) | See below. |

**Monthly Brokerage**

- **Filters** (they stay on top of the results): **From**, **To**, **Broker** (type a name, code or `b.ali`; empty = all brokers), **Paid** (Outstanding only / Fully paid only / Paid and outstanding). Press **Show Brokerage**.
- Brokerage is earned on D.O.s marked **work complete**, at the contract's **brokerage rate × bags** (or the voucher's own broker and rate when it has no contract).
- **Posted** cash payments to the broker are applied **oldest first** across all their brokerage, giving *Paid* and *Due* per D.O.
- Results are grouped per broker with a **Subtotal**. Click the broker's name for their ledger.
- **Voucher / D.O.** and **Contract** numbers are links that open that saved record (read-only) on its page.

---

## 19. Year-end Profit & Loss

Main Reports → Year-end Profit & Loss, or the Year-end Statements in the Accounts menu.

Choose **Period from / to** → **Show period**. Tabs: **Trading A/C** (sales − cost of goods), **P&L A/C**, **Business Expenses**, **Home Expense Statement**, **Partners Distribution**, **Balance Sheet**.

| Button | What it does |
|---|---|
| **Post closing journal & lock period** | Closes revenue/expense accounts into Trading → P&L → Partners Distribution, shares the result between partners (fixed amounts first, then percentages) and the owner (rest → Retained Earnings), and **locks** the period so its entries can no longer change. Disabled while there are warnings (unposted entries, posted D.O.s not confirmed, missing partner setup…). |
| **Post reversal & reopen** | Needs an audit reason. Posts an exact reversal and unlocks the period. |
| **Configure Chart of Accounts** | Opens the chart (to set partners, roles, etc.). |
| **Recent period close audit** | History of closes and reopens. |

---

## 20. What each entry posts (debit / credit)

| Entry | Debit | Credit | When |
|---|---|---|---|
| Purchase Voucher | Inventory (+ Tax Receivable if taxed) | Supplier | Posted in Day Book |
| Purchase Voucher with **Invoice Sold To** | Sold To party (full amount with tax) | Supplier | Posted in Day Book |
| Sale Voucher / D.O. | Buyer | Sales Revenue (+ Sales Tax Payable if taxed) | **Confirmed** on Dashboard |
| Sale Voucher / D.O. with **Invoice Sold To** | Buyer (full amount with tax) | Sold To party | **Confirmed** on Dashboard. *Work complete* then posts only the brokerage, no cost. |
| D.O. work complete | Cost of Goods Sold | Inventory (average cost, also for oversold bags; no cost if the quality was never purchased) | Mark work complete |
| D.O. work complete (contract, or voucher without a contract, has a broker) | Brokerage Commission Expense | Broker / B.&lt;name&gt; account (bags × brokerage rate) | Mark work complete |
| Cash Receipt | Cash in Hand / Cheques on Hand / the chosen bank | Buyer | Posted |
| Cash Payment | The party or account picked | Cash in Hand / Cheques on Hand / the chosen bank | Posted |
| Opening balance (Cash Reconciliation) | Cash in Hand, Cheques on Hand | Owner Capital (the other way round when the books had more) | When it is saved |
| Journal Voucher | Chosen debit account | Chosen credit account | Posted |
| Capital Tracking | Cash in Hand | Owner Capital | Posted |
| Business Expense | Operating Expenses | Cash in Hand | Posted |
| Home Expenses | Home Expenses | Cash in Hand | Posted |
| Cash Detail – Expense / Income | Operating Expenses / Cash | Cash / Other Income | Posted |
| Cash Detail – Deposit / Withdrawal | Bank / Cash | Cash / Bank | Posted |
| Cash Detail / Capital Tracking with an **account** picked in Party (e.g. Rent, a loan) | That account replaces the usual one above | Cash in Hand is the other side | Posted |
| Party opening balance | Party (Buyer) or Owner Capital | Owner Capital or Party (Supplier/Broker) | When the party is saved |

Contracts (sale and purchase) post nothing.

---

## 21. Rules the system enforces

- Voucher, D.O. and contract numbers are generated by the server; you cannot type them.
- A D.O. cannot exceed the contract's remaining bags, checked when saving **and again when confirming**.
- A D.O. may exceed the stock in hand; the extra bags are shown as oversold.
- A Purchase Voucher needs a supplier (or a contract that has one).
- **Invoice Sold To** must be a saved party, different from the buyer or supplier of the voucher.
- A voucher with **Invoice Sold To** never touches your stock, sales, purchases or profit: only the two parties' khatas.
- A buyer over their **credit limit** cannot be confirmed without the override PIN.
- Confirmed D.O.s are locked: no edit, delete or unpost.
- Dates inside a **closed year-end period** cannot be posted, edited or deleted until the period is reopened.
- Only active, bottom-level accounts can receive postings; inactive parties cannot be posted to.
- A **Cheque** line needs its cheque number; a **Bank** line can only use an account under *Cash & Bank*. The party and the method cannot be the same account.
- A reconciliation cannot be dated before the opening balance or after today, and its log cannot be edited or deleted.
- Yarn SKUs are exactly 4 digits; each SKU belongs to exactly one quality.
- Bags are whole numbers; money has at most 2 decimals.

---

## 22. Logins, users and roles

Nobody can open any page without logging in. **Log out** is on the right of the top menu. Five wrong passwords block that email for a minute.

**A login stays for 30 days.** Every page you open starts the 30 days again, so a person who uses the software is not asked for the password again. **Log out** ends it at once on that browser, and the next login starts a new 30 days. On a computer that other people use, log out when you finish. To change the days, set `SESSION_LOGIN_DAYS` in `.env` (30 when it is not there).

**The owner** can do everything, and is the only one who sees **Users & Roles** (right of the top menu).

1. **Roles tab:** type a role name and tick what it may do on each page.
   - **See, Add, Edit, Delete, Print** are separate for every page. Ticking any of them also ticks See; removing See removes the rest.
   - Quick buttons: *Tick everything*, *See only*, *Everything but Delete*, *Clear all*.
   - Some pages have no typing, so Edit means something else there: Dashboard = **Confirm D.O.**, Day Book = **Post / Unpost** (and Mark work complete), Year-end Profit & Loss = **Close / Reopen year**, Cash Reconciliation = **Change opening balance**.
2. **Users tab:** type the person's name, email and password, and choose a role. They log in with that email and password.

How it behaves:

- Pages a role cannot see disappear from the menu, the Dashboard buttons and the Alt keys; links to them become plain text. Opening the address by hand is refused.
- Without **Add** the empty form is hidden. Without **Edit** the Edit button of a saved entry becomes **View**.
- Without **Print** there is no Print, PDF or CSV.
- Editing or deleting from the Day Book or Dashboard needs that right on the entry's own page.
- The **+** button for a new party on entry pages needs Add on *Add Party*.
- Search Entries finds only entries of pages the person may see. Reports show all figures of that report.
- A changed role works from the next page the person opens. Switching off **Can log in**, or changing the password, logs them out.
- The last owner cannot be deleted, switched off or given another role.

### Forgot password

1. On the login page press **Forgot password?**, type your email and press **Send link**.
2. Open the email and press **Set a new password**. The link works once, for 60 minutes, and only the newest link works.
3. Type the new password twice and save. Then log in with it. The person is logged out on every other browser.

| Message | Meaning |
|---|---|
| Type your email / This is not a valid email | The box is empty, or the text is not an email |
| Invalid email. No login exists with this email | No user has this email. Check the spelling |
| This login has been turned off | **Can log in** is off for this person |
| A link was sent to this email just now | One link a minute. Look in the inbox and spam |
| Too many tries | Ten tries in ten minutes from one internet connection |
| Emails are not set up on this software yet | Do the email setup below |
| The email could not be sent | No internet, or wrong email settings in `.env`. The reason is in `storage/logs/laravel.log` |
| This link is used or too old | Press **Get a new link** |
| The two passwords are not the same / needs at least 8 characters | Type the new password again |

**Email setup (once on each computer or server).** The software needs an email account to send from. With Gmail: turn on 2-Step Verification, make an *App password* in the Google account, and write this in `.env`:

```bash
APP_URL=https://your-address.com      # the address people open; the link in the email starts with it
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=you@gmail.com
MAIL_PASSWORD="the app password"      # not the normal Gmail password
MAIL_FROM_ADDRESS="you@gmail.com"
MAIL_FROM_NAME="QYH"
```

Then run `php artisan optimize:clear`. Never commit `.env`.

Lost the owner password and email does not work? Run this on the computer that hosts the app; it asks for a new one:

```bash
php artisan app:make-owner you@example.com
```

### Demo for visitors

Open **/demo** after the address of the software, for example `https://your-address.com/demo`. It is the whole software with made-up data (Demo_Buyer_1, Demo_Supplier_1, DEMO_YARN_1…) and needs no login.

- **Nothing in the demo touches the real data.** Every browser gets its own database file in `storage/app/private/demo`; the real database is not read or changed.
- **What a visitor enters shows only in that browser.** Another browser or computer starts with the clean sample data. A private (incognito) window also counts as another browser.
- **After 7 days it is over.** The seven days count from the first visit; the blue line on top shows the date. Then that browser starts again with the clean sample data. Old files are deleted when the next new visitor opens the demo.
- Every entry page starts with 7 to 13 entries. They are made again each day, so their dates stay recent; the first new visitor of a day waits a few seconds longer.
- The demo sends no emails and has no login, logout or override PIN.
- At most 500 demos are open at once, and 20 new ones an hour from one internet connection.
- The server needs the PHP extension `pdo_sqlite` (`sudo apt install php8.4-sqlite3`).

---

## 23. Encryption

| What | How it is protected |
|---|---|
| What you enter: names, phones, addresses, voucher / contract / D.O. / cheque numbers, bags, rates, amounts, credit limits, balances, ledger debit and credit, notes, yarn SKUs, user names and emails, role permissions | Each value is locked by the software (AES-256) before it is saved. In phpMyAdmin or a backup it looks like `enc1::Zk3x…` |
| The database files themselves | Also encrypted on the disk by the database server, **after the server setup below** |
| Login passwords | One-way hash (bcrypt); nobody can read them back |
| Login sessions and cookies | Encrypted with `APP_KEY` (`SESSION_ENCRYPT=true` in `.env`) |
| Data between the browser and the server | Encrypted only when the site opens with `https://` |

The software works exactly the same: it opens the values when it reads them, so totals, search, sorting and reports do not change.

### 23.1 Locked values

`php artisan migrate` locks everything already saved, and from then on every new or changed value is locked too. Take a backup and stop people from entering data while it runs (`php artisan down`, then `php artisan up`).

> **`APP_KEY` in `.env` is the key to all data. If it is lost or changed, nobody can recover the data.** Keep a copy of `.env` in a safe place away from the server and away from the backups. Never run `php artisan key:generate` on a system that has data.

- **A backup needs its key.** To open a backup on another computer, that computer's `.env` must have the same `APP_KEY`.
- **Still readable in the tables:** dates, record numbers (ids) and the links between records, account codes, the page a record belongs to, the party / account type, and flags such as posted or confirmed. The database needs these to find and connect records. A test (`EncryptedDataTest`) fails when a new column is neither encrypted nor on this list.
- **Equal values can be recognised** in the columns the software looks up exactly (party name, yarn quality and SKU, voucher, contract, D.O. and reference numbers, payment method, email): two rows with the same yarn have the same text, but what it says cannot be read.
- **Do not type values by hand in phpMyAdmin**, and do not calculate totals there; use the software.
- **To go back to readable tables:** `php artisan migrate:rollback --step=1` opens everything again. Use it only while the migration that locks the data is still the last one.

**What it does not stop:** a person who logs in to the software sees normal data, and a person who has both the database and `.env` can open it. Keep strong passwords.

### 23.2 Encrypted database files on the server

This second layer protects a stolen disk, copied database files or a hosting snapshot, including the values listed above as still readable.

> **The key file is as important as the data.** Without it the database does not start and **nobody can recover the data**. Keep a copy in a safe place away from the server, never in git and never beside the backups.

**Setup on the server** (Ubuntu / Debian, once, as root). First see which database it is: `mysql -e "select version()"`.

1. Make a backup and check that the file is not empty: `mysqldump --single-transaction --routines YOUR_DATABASE > /root/before-encryption.sql`
2. Create the key.
   - **MariaDB:**
     ```bash
     mkdir -p /etc/mysql/encryption
     [ -e /etc/mysql/encryption/keyfile ] || echo "1;$(openssl rand -hex 32)" > /etc/mysql/encryption/keyfile
     chown -R mysql:mysql /etc/mysql/encryption && chmod 700 /etc/mysql/encryption && chmod 600 /etc/mysql/encryption/keyfile
     ```
   - **MySQL 8.0:** the server creates its own key at `/var/lib/mysql-keyring/keyring`; only make the folder: `install -d -o mysql -g mysql -m 750 /var/lib/mysql-keyring`
3. Add the settings.
   - **MariaDB:** new file `/etc/mysql/mariadb.conf.d/99-encryption.cnf`
     ```ini
     [mysqld]
     plugin_load_add = file_key_management
     file_key_management_filename = /etc/mysql/encryption/keyfile
     file_key_management_encryption_algorithm = AES_CBC
     innodb_encrypt_tables = ON
     innodb_encrypt_log = ON
     encrypt_tmp_files = ON
     encrypt_binlog = ON
     ```
   - **MySQL 8.0:** new file `/etc/mysql/mysql.conf.d/99-encryption.cnf`
     ```ini
     [mysqld]
     early-plugin-load = keyring_file.so
     keyring_file_data = /var/lib/mysql-keyring/keyring
     default_table_encryption = ON
     innodb_redo_log_encrypt = ON
     innodb_undo_log_encrypt = ON
     binlog_encryption = ON
     ```
4. Restart the database: `systemctl restart mariadb` (or `mysql`). If it does not start, remove the new settings file and restart again; nothing is encrypted yet.
5. In the project folder run `php artisan app:encrypt-database`. It encrypts every table and prints the result. Then **copy the key file to a safe place**, and delete `/root/before-encryption.sql` when everything works. Binary logs written before the setup are still readable: if `show binary logs` lists old ones and you have no replica, remove them with `flush binary logs; purge binary logs before now();`.
6. Encrypted backups from now on (asks for a password; keep it safe too):
   ```bash
   mysqldump --single-transaction --routines YOUR_DATABASE | openssl enc -aes-256-cbc -pbkdf2 -salt -out backup.sql.enc
   openssl enc -d -aes-256-cbc -pbkdf2 -in backup.sql.enc -out backup.sql   # to open it again
   ```

`php artisan app:encrypt-database --check` shows at any time what is encrypted and changes nothing. New tables are encrypted automatically. **XAMPP** on Windows does not include the encryption plugin, so there the command stops and changes nothing.

---
## 24. For developers

| Area | Where |
|---|---|
| Entry pages (store / update / delete, validation) | `app/Http/Controllers/BusinessPageController.php`, views in `resources/views/business/` |
| Day Book actions, reports, ledger, trial balance, monthly brokerage | `app/Http/Controllers/AccountsReportController.php`, views in `resources/views/reports/` |
| Journal posting rules | `app/Accounting/JournalPostingService.php` |
| Party ledgers, code ranges, opening balances | `app/Accounting/ChartAccountService.php`, `app/Http/Controllers/PartyController.php` |
| Cash opening balance, book balances and the reconciliation log | `app/Accounting/CashReconciler.php`, `CashReconciliationController`, `resources/views/accounts/cash-reconciliation.blade.php` |
| Year-end close | `app/Accounting/YearEndProfitDistributionService.php` |
| Yarn quality / SKU catalog | `app/Accounting/YarnQualityCatalog.php` |
| Dashboard | `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php` |
| F7 / F8 viewer, `?record=ID&edit=1` links | `resources/views/components/entry-history.blade.php` |
| Yarn SKU ↔ quality search | `resources/views/components/yarn-quality-lookup.blade.php` |
| `b.name` brokerage shortcut in broker boxes | `resources/views/components/brokerage-shortcut.blade.php` |
| Global keys, number rules, mouse-wheel guard, menu shortcuts, popup centring | `resources/views/components/main-navigation.blade.php` |
| Searchable dropdowns (every `<select>`; opt out with `data-native-select`) | `public/js/searchable-select.js` |
| Blue report links | `resources/views/components/ledger-link.blade.php`, `resources/views/components/record-link.blade.php` |
| + quick-add party popup on entry pages | `resources/views/components/party-quick-add.blade.php` |
| Colours of the whole software (base `#EFF5FF` and `#EFF3F9` with darker shades) | `resources/views/components/theme.blade.php` |
| Same cards, tables, tabs and totals on every page | `resources/views/components/theme-finish.blade.php` |
| Page toolbar, CSV export | `resources/views/components/page-toolbar.blade.php`, `public/js/page-toolbar.js` |
| Print and PDF paper | `public/js/print-paper.js` |
| Page list (titles, menu groups, shortcuts) | `config/business.php` |
| Pages and actions a role can have (a new page must be added here) | `config/access.php` |
| Access check on every request (a new route must be added here, or only the owner can use it) | `app/Http/Middleware/CheckPageAccess.php` |
| Table encryption command | `app/Console/Commands/EncryptDatabase.php` |
| Locked values: the list of encrypted columns (add a new column here **and** lock its saved values in a migration) | `app/Database/EncryptedColumns.php` |
| Locking / opening, and search, sort and totals on locked columns (raw SQL such as `SUM(amount)` cannot be used on them) | `app/Database/FieldCipher.php`, `app/Database/EncryptedQueryBuilder.php`, `app/Database/EncryptsColumns.php` |
| Login, users, roles | `LoginController`, `UserController`, `RoleController` in `app/Http/Controllers/`, views in `resources/views/auth/` and `resources/views/users/` |
| Demo at `/demo` | `app/Demo/DemoSite.php` (files, seven days, switching the database), `app/Demo/DemoData.php` (sample data; a new entry page needs entries here), `ServeDemo` and `LogInToDemo` in `app/Http/Middleware/` |
| Forgot password | `PasswordResetController`; the email is in `resources/views/emails/`, its subject and link in `AppServiceProvider`; the frame of the pages is `resources/views/components/auth-page.blade.php` |
| Hiding buttons and links a role cannot use | `resources/views/components/main-navigation.blade.php`, `public/js/page-access.js`, `public/js/page-toolbar.js` |

Run the tests:

```bash
php artisan test --compact
vendor/bin/pint --dirty     # code style
```
