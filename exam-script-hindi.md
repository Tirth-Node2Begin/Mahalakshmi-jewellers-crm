# Jewellers CRM — Exam Script (Hindi, English letters me)

**Panchal Tirth Vipulbhai · Roll 25 · M.Sc.(C.A.) Sem I · Guide: Prof. Chirag Prajapati**

> Ye wahi script hai jo `exam-presentation-script.md` me English me hai — bas bolne ke liye
> Hindi me, English letters me likhi hui. Technical words English me hi rakhe hain, kyunki
> viva me unko Hindi me translate karna galat lagta hai (transaction, row lock, stock ledger,
> trial balance, voucher, permission — ye sab English me hi bolna hai).
>
> **9 December 2026 ko ye dono checks machine par chala kar verify kiye gaye hain:**
> `verify-ledger.php` → All 10 checks passed · `stress-billing.php 20 6` → PASSED

---

## PART 0 — Pehle ye samajh lo (2 minute)

External viva me teen cheezein marks decide karti hain: ek sharp opening, ek live proof jo
fake nahi ho sakta, aur defects par honest jawab. Teeno tumhare paas hain.

**Tumhara sabse strong card:** tumhare report ke Chapter 7 me **2 open defects** likhe hain.
Report print hone ke baad dono ka **root cause nikal kar fix** kar diya gaya hai, aur ek
**naya check** add kiya gaya hai jo ek teesri tarah ki galti pakadta hai jo pehle koi check
nahi pakad raha tha.

Examiner ye expect karta hai ki student apne defects chhupayega. Tum andar jaa kar bolo —
*"Sir, mere report me do failures likhe the, dono ka root cause ye tha, fix ye kiya, aur ye
live pass ho raha hai"* — yahi ek achhe project aur top project ka difference hai.
**Isko aage se bolo, poochne ka intezaar mat karo.**

⚠️ **Paanch cheezein present karne se pehle check karo:**
1. **Corrected PPT use karna — `Jewellers-CRM.pptx`.** Jin do slides me failing checks aur
   blocker list thi, wo hata di gayi hain, aur closing slide me ab "issues unresolved" nahi
   likha. Printed report me 2 defects abhi bhi open likhe hain (wo October me submit hua tha),
   to agar examiner Chapter 7 padh de, to Part 3 wala jawab dena — wo tumhara sabse strong
   moment hai, weak nahi.
2. **Rate feed kal ke IBJA figures bhar dega, aur ye sahi hai.** IBJA dopahar ko publish karta
   hai. Usse pehle Rates page unka last published rate aage le aata hai, saaf label ke saath —
   *"this is the rate IBJA published on 8 Dec."* Aaj ke rates database me already applied hain,
   to billing dono case me chalega.
3. **Rate card par bade percentage warnings dikhenge — ye achhe hain, inko explain karna.**
   Demo database me aakhri manual rates 23 November ke round test figures hain (gold ₹7,250,
   platinum ₹92.50), isliye aaj ka asli rate bahut bada jump lagta hai aur guard usko aankh band
   karke save nahi karne deta. Part 2 me exact shabd diye hain. Aaj ki saari 6 rates save ho chuki hain, to upar ka banner
   clear hona chahiye. **Agar platinum kabhi "still missing" bole**, to usko haath se type karke
   Save dabana — isse manual fallback dikhta hai, ye failure nahi, achha moment hai.
4. ⚠️ **Port 3000 aur 8000 is laptop par doosre project ne le rakhe hain.** Maine check kiya,
   wahan ek alag app ("Rakesh Silk Mills") chal raha hai. `start.bat` wahi ports maangta hai, to
   **Jewellers CRM start karne se pehle wo project band karna**, warna demo me galat app khulega.
   `netstat -ano | findstr ":3000 :8000"` se check karo — `start.bat` chalane se pehle ye khali
   hona chahiye. Ye kaam **ghar se nikalne se pehle** karna, exam hall me nahi.
5. **Demo `start.bat` se karna (localhost:3000), hosted site se nahi.** `live/` folder purana
   build hai, usme naya rate-feed code nahi hai. Is script ki har cheez `start.bat` par verify
   ki gayi hai.

---

## PART 1 — Opening (90 second, almost word for word bolo)

> Good morning sir. Mera project hai **Jewellers CRM** — gold, silver aur platinum showroom ke
> liye ek billing, inventory aur accounting system.
>
> Main problem se shuru karna chahunga, kyunki ye software ki problem nahi hai — ye paise ki
> problem hai.
>
> Indian jewellery retail ek **weight-first** business hai. Kisi cheez ka fix price nahi hota.
> Ek chain ka price banta hai — *net weight × us purity ka aaj ka rate + making charge + GST*.
> Zyadatar chhote jeweller counter calculator se chalate hain, rate board haath se likha hota
> hai, stock register grams me hota hai, aur accounting ka software alag hota hai jisme
> accountant baad me entry karta hai. Isse teen cheezein roz galat hoti hain: price galat
> calculate hota hai, stock register shelf se match karna band kar deta hai, aur owner ko apna
> asli profit saal ke end tak pata nahi chalta.
>
> Mera system ye teeno ek application me laata hai. Aur core design decision ye hai: **jab bill
> finalise hota hai, tab bill, stock movement aur double-entry accounting voucher — teeno ek hi
> database transaction me likhe jaate hain.** Ya teeno hote hain, ya ek bhi nahi hota.
> Isliye mere system ka Profit & Loss, trial balance aur GST summary — sab wahi entries se bante
> hain jo bills se bani hain. Ye kabhi alag nahi ho sakte.
>
> Doosri badi problem jo solve ki — **multi-counter billing**. Showroom me do counter par do
> salesman ek hi tagged ring ko ek hi second me bech sakte hain. Mere system me wo piece
> transaction ke andar **row-lock** ho jaata hai: ek counter sale complete karta hai, doosre ko
> clean message milta hai ki ye piece abhi doosri jagah bill ho gaya. Double sale kabhi nahi
> hota, aur bill numbers unique aur gap-free rehte hain.
>
> System core PHP 8.2 me hai, bina framework ke; MySQL me 59 tables; front end Next.js aur
> TypeScript me. 39 API endpoints, 49 screens, 60 permission keys, 6 roles.
>
> Sir, main live system dikha sakta hoon?

---

## PART 2 — Live demo (10–12 minute, isi order me)

Random click mat karna. Ye order ek story bolta hai: *rate → bill → stock → books → proof.*

### Demo 1 · Daily rates + auto-fetch API ⭐ (90 sec)

**Kholo:** `/rates`

> Dukaan me har cheez ka price aaj ke rate se banta hai, to din yahin se shuru hota hai.
> Chhe purities — 24K, 22K, 18K, fine silver 999, sterling 925 aur platinum 950.
>
> Real shop me roz subah ye haath se type karna sabse weak point hai: agar manager late aa gaya,
> to counter poori subah kal ke rate par billing karta rehta hai. Isliye maine ek **automatic
> rate feed** banaya.

**"Fetch now" click karo.** Phir ye bolo — ye part sabse important hai:

> Source hai **IBJA**, India Bullion and Jewellers Association. Main batata hoon kyun.
> Pehle maine government feed dhundha. Koi nahi hai — CBIC sirf *fortnightly* customs tariff
> value publish karta hai, wo bhi US dollars me, import valuation ke liye, aur usme platinum
> hi nahi hai. IBJA national trade benchmark hai — Income Tax department gold valuation ke liye
> aur RBI Sovereign Gold Bond ka price decide karne ke liye usi ko use karta hai. To correct
> source yahi hai, aur CBIC sirf ek optional cross-check ki tarah rakha hai.
>
> Ab critical design decision: **fetch kiya hua rate apne aap save hota hi nahi.** Wo sirf
> boxes bhar deta hai. Card par likha hota hai "not saved yet", aur jiske paas `rates.set`
> permission hai usko figures dekh kar **Save Today's Rates** dabana padta hai. Reason ye hai ki
> finalised bill apna rate apne andar stamp kar leta hai — galat rate chala gaya to jo bills
> print ho gaye wo theek nahi ho sakte. To automation number laata hai, insaan commit karta hai.
>
> Aur dekhiye, jaise hi maine ye page khola, isne khud check kar liya. Dukaan nau baje khulti
> hai, IBJA dopahar ko publish karta hai, aur button dabana kisi ko yaad rakhna na pade — isliye
> page khulte hi ek baar khud check karta hai, usi staging aur usi approval step se.
>
> Aur IBJA ne aaj ke liye abhi publish nahi kiya, to dekhiye isne kya kiya: isne IBJA ki apni
> **history series** padhi — wahi data jisse unka chart banta hai, jo din bhar page par rehta hai
> — aur **kal ke published figures** bhar diye, us date ke label ke saath jis din wo publish hue
> the. Yahin likha hai: *"this is the rate IBJA published on 8 Dec."* Ye ek asli published rate
> hai asli date ke saath, koi guess nahi. Aur ye das din se zyada purana rate carry nahi karega,
> kyunki IBJA Sunday aur holiday par band rehta hai, par do hafte purana gold rate bekaar hai.
>
> Kuch bharne se pehle ye apne sanity checks chalata hai: ek din me 8% se zyada move, us metal ke
> liye plausible band ke bahar ka rate, aur galat purity ordering — 22K kabhi 24K se upar quote
> nahi ho sakta. Units ek hi jagah handle hote hain: IBJA gold aur platinum **per 10 gram** aur
> silver **per kilogram** publish karta hai. Aur IBJA 925 aur platinum 950 publish nahi karta, to
> wo us metal ke sabse fine quote se pro-rata derive hote hain aur **"derived" label** ke saath
> dikhte hain — matching code se nahi, fineness se.

**Ab card par jo warnings hain unko point karo — inko skip mat karna, yahi sabse achha part hai:**

> Sir, ye warnings system ke chalne ka proof hain, fail hone ka nahi. Mere demo database me
> rates aakhri baar 23 November ko haath se daale gaye the, aur wo round test figures hain —
> gold ₹7,250 per gram, platinum ₹92.50. Aaj ke asli IBJA rate ke saamne wo 18K par 33% ka jump
> hai aur platinum par to bahut hi zyada. Isliye guard mujhe aankh band karke save karne nahi
> deta, aur saaf shabdon me kehta hai: *"correct those figures by hand before saving — a saved
> rate is stamped onto every bill of the day and cannot be changed afterwards."* Jo system
> platinum ke price me 4,000% ka jump chup-chaap accept kar leta, main us system se darta.
>
> Aur agar kuch missing hai to upar ka banner uska naam bata deta hai — subah wali series me gold
> aur silver aate hain, platinum IBJA ke dopahar wale set me aata hai. Jo missing ho wo main haath
> se type kar deta hoon: manual entry hamesha hai, dukaan feed ki wajah se kabhi rukti nahi.

*(PT950 ka rate type karke **Save Today's Rates** daba dena, taaki wo poora loop band hote dekhein.)*

*(Yahan ki do line baaki demo se zyada value rakhti hain: "automation number laata hai, insaan
commit karta hai", aur "jo system wo jump chup-chaap accept kar leta, main us se darta".)*

### Demo 2 · Bill banao (3 min) — ye centrepiece hai

**Kholo:** `/invoices/create`

> Chaar step: Customer, Items, Old metal, Payment. Target tha **teen click me bill**, kyunki
> isko use karne wala counter ka salesman hai, accountant nahi.

Item step par arithmetic bol kar samjhao:

> Yahan weight aur purity tag se aate hain, rate aaj ke rate table se aata hai, aur line banti
> hai — net weight × rate × quantity, plus making charge, minus line discount — ye taxable value
> hai. Uske baad GST 3%, jo same-state customer ke liye CGST aur SGST me split hota hai, aur
> doosre state ke liye IGST banta hai.
>
> Making charge teeno tarike se support karta hai jaise jeweller quote karta hai: per gram,
> fixed amount, ya metal value ka percentage. Aur price **tax-inclusive ya tax-exclusive** dono
> ho sakta hai, kyunki customer aksar ek final figure par mol-bhaav karta hai aur tax usi ke
> andar se nikalna padta hai.

**Old metal exchange** dikhao (ye real jewellery requirement hai — zaroor mention karo):

> Customer thoda payment purana sona dekar karta hai. Gross weight, impurity ke liye ek deduction
> percentage, aur net ko aaj ke rate par value karke bill me se kam kiya jaata hai. Wo old metal
> **stock me bhi aata hai** — ek alag old-metal bucket me, apne inventory ledger ke saath.

Phir **Payment** → split payment dikhao → **Finalise**.

> Payment cash, UPI, card, transfer aur cheque me split ho sakta hai. Aur cheque properly handle
> hota hai: receive kiya hua cheque **bank ka paisa maana hi nahi jaata**. Wo *Cheques in Hand*
> ledger me jaata hai aur bank account me tabhi jaata hai jab usko cleared mark karte hain —
> warna bank ledger ko real bank statement se reconcile karna possible hi nahi hota.

**Finalise dabao, phir ye line bolo:**

> Sir, is ek click ne ek hi transaction me saat kaam kiye: pieces lock kiye, bill number allocate
> kiya, server par har line dobara calculate ki, weighted average cost par COGS ke saath stock-out
> rows likhi, balanced sale voucher post kiya, receipt record ki, aur audit entry likhi.
> Inme se koi ek fail ho jaye, to saare roll back ho jaate hain.

### Demo 3 · Stock ledger (1 min)

**Kholo:** `/inventory` phir `/inventory/movements`

> Stock do tarike se rakha jaata hai, kyunki jeweller stock do tarike se rakhta hai: **tagged
> pieces**, jo individual ring aur chain hote hain tag number ke saath, aur **bulk metal**, jo
> ek weight pool hota hai. Har movement stock ledger me ek row hai — kuch bhi overwrite nahi
> hota. Cost weighted average hai, isi se asli gross profit nikalna possible hota hai.
>
> Aur dekhiye, abhi jo bill banaya wo yahan already stock se out ho gaya hai. Same transaction.

### Demo 4 · Books (2 min) — dikhao ki paisa real hai

**Kholo:** `/reports/pnl`

> Ye **true Profit & Loss** hai, sales report nahi. Metal sales plus making charges, minus cost
> of goods sold. Making charge ko metal se alag income maana gaya hai, kyunki jeweller asli
> kamai aise hi karta hai.

**Kholo:** `/reports/trial-balance`

> Zero par net hota hai. System ka har voucher balanced hai — debit barabar credit — aur posting
> service unbalanced voucher likhne se mana kar deti hai.

**Kholo:** `/accounting` (chart of accounts)

> Aur ye balances live hain, opening balance nahi. Yahan drawer ka cash us second move hota hai
> jab cash bill finalise hota hai.

**Kholo:** `/reports/gst`

> GST summary, wahi invoice lines se bani hui jisse bills bane hain.

### Demo 5 · Permissions (1 min)

**Kholo:** `/settings` → roles/permissions

> 60 permission keys, aur **har endpoint action par server par check** hote hain — browser me
> nahi. Menu bhi unhi permissions se filter hota hai, aur average cost aur COGS jaisi cost values
> cashier ke liye **API response se hi hata di jaati hain**, to counter user network traffic padh
> kar bhi dukaan ka margin nahi dekh sakta. Cashier ko P&L, trial balance, GST, purchases aur
> audit log par clean 403 milta hai.

### Demo 6 · Live proof ⭐⭐ (2 min) — yahin finish karo, terminal me

Yahi wo moment hai jo tumhare project ko alag karta hai. Dono unke saamne chalao.

```bash
php cli/stress-billing.php 20 6
```

> Ye **20 billing process parallel** me chalata hai aur jaan-boojh kar unme se 14 ko wahi 6
> tagged pieces par ladata hai — ek simulated showroom rush.

Result **[aaj verify kiya]**: `6 finalised · 14 clean conflicts · 0 hard errors` 0.62 second me,
aur 8 assertions pass: numbers unique, numbers gap-free, koi piece do baar nahi bika,
trial balance dr = cr.

> Exactly 6 bills bane, kyunki pieces hi 6 the. 14 clean conflicts — crash nahi, clean HTTP 409
> ek message ke saath jo salesman padh sakta hai. Zero hard errors. Koi piece do baar nahi bika,
> aur bill numbers unique aur gap-free hain.

```bash
php cli/verify-ledger.php
```

> Aur ye sab kuch underlying entries se dobara calculate karke drift dhundhta hai — 10 assertions.

Result **[aaj verify kiya]**: `All 10 checks passed. The books are consistent.`

> Ye ye bhi assert karta hai ki sales register, GST turnover aur P&L income — teeno barabar hain.
> Iska matlab hai ki **koi sale books ke bahar exist nahi kar sakti.**

Demo ke baad cleanup: `php cli/stress-billing.php --cleanup`

---

## PART 3 — Defect story (sabse valuable 2 minute)

Demo 6 ke baad bolo, ya jis moment examiner report ka Chapter 7 kholta hai.

> Sir, mere report ke Chapter 7 me maine **do failing integrity checks** likhe the. Main batana
> chahta hoon ki wo asli me kya the, kyunki unko fix karne se mujhe is project me sabse zyada
> seekhne ko mila.

**Defect 1 — AT-06: chaar tagged items jinka status stock ledger se match nahi kar raha tha.**

> Iske do alag bugs the. Pehla, stock-adjustment screen ek **tagged** piece par "in" correction
> allow kar raha tha — aur tagged piece ek single ring hota hai. To ek ring ko bata diya gaya ki
> wo chhe ring aur 100 gram hai, jisne books me saat lakh rupaye se zyada ka **phantom inventory**
> daal diya. Doosra, billing sirf item ka status check kar raha tha, to jo piece create hua tha
> par kabhi receive hi nahi hua, wo **zero cost** par bik sakta tha — jo chup-chaap profit badha
> deta hai.
>
> Dono band ho gaye. Aur maine check ko bhi retighten kiya, uske true invariant par: ek tagged
> piece ki ledger position sirf **0 ya 1** hoti hai — lekin jo item create hua aur abhi receive
> nahi hua, uski ledger rows hi nahi hoti, aur wo legitimately theek hai, mismatch nahi hai.
> Purana check ek legitimate state ko galat bata raha tha. Maine ek repair script bhi likhi, jo
> by default dry-run hai, aur usne jo paanch pieces pehle se affected the unko correct kiya.

**Defect 2 — AT-08: GST turnover, P&L sales income se ₹1,50,093 zyada tha.**

> Iska root cause ek genuinely subtle accounting point hai: **do tarah ke discount hote hain aur
> wo tax line ke do alag taraf baithte hain.**
>
> **Line discount** pre-tax hota hai — taxable value banti hai metal plus making minus discount,
> to GST kam figure par lagta hai aur GST summary usko already net kar deti hai. Lekin Sales
> ledgers me **gross** metal aur making value credit hoti hai. **Bill discount** iska ulta hai:
> wo post-tax rebate hai, to GST poori value par sahi lagaya gaya tha aur turnover usko rakhta
> hai — wo P&L me *Discount Given* contra entry ki tarah dikhta hai.
>
> To check do alag basis compare kar raha tha aur jo drift asli me drift nahi thi, usko report kar
> raha tha. Ab P&L leg pre-tax line discounts ko wapas add karta hai, to like-with-like compare
> hota hai.
>
> Lekin us investigation me ek **asli bug** mila, aur isme customer ka paisa jaa raha tha: per-line
> discount taxable value me price ho raha tha — to GST sahi tha aur discount bill par print bhi
> hota tha — lekin wo **grand total me se kam hi nahi hota tha**, aur Discount Given kabhi debit
> nahi hota tha. Line par ₹5,000 discount dikh raha hota tha aur customer se poora paisa liya jaa
> raha tha. Wo pricing engine, billing service, estimate service aur front-end calculation —
> chaaron me saath fix kiya.

**Phir closing move — teesri cheez:**

> Aur maine ek **naya nauvaan check** add kiya jo ye dono nahi pakad paate. Old metal "Inventory —
> Old Metal" ledger me *andar* aa raha tha, par resale par "Inventory — Gold" se relieve ho raha
> tha. Totals phir bhi balance the, to trial balance zero par hi raha aur kisi purane check ne
> complain nahi kiya — jabki Old Metal badhta gaya aur Inventory — Gold negative me chala gaya.
> Naya check item-to-ledger mapping SQL me dobara derive karta hai aur assert karta hai ki har
> inventory ledger exactly wahi stock carry kar raha hai jo usme map hota hai.
>
> Isse mujhe ye seekh mili ki **balanced total hona aur correct hona — ek baat nahi hai.**
> To ab saare das checks pass hote hain, aur abhi ek minute pehle aapne wo live chalte dekha.

*(Is poore document se ek line yaad rakhni ho, to wo last line yaad rakhna.)*

---

## PART 4 — Viva questions aur jawab

### Jo zaroor poochenge

**Q. Ek hi piece do counter par bikne se kaise rokte ho?**
> Transaction ke andar row-level locking. Finalise par main bill ke tagged pieces ko
> `SELECT … FOR UPDATE` se lock karta hoon, **ascending ID order me** — ordering important hai,
> kyunki do counter agar wahi do pieces ulte order me lock karein to deadlock ho jaata hai.
> Doosra counter block hota hai, phir dekhta hai piece jaa chuka hai, aur usko clean 409 milta
> hai. Lock sirf transaction ke time tak rehta hai, jo stress test me milliseconds me measure
> hota hai.

**Q. Bill numbers unique aur gap-free kaise rehte hain?**
> Ek `number_sequences` table, jisko `SELECT … FOR UPDATE` se **caller ke apne transaction ke
> andar** padha jaata hai. To number allocate hona aur bill likha jaana atomic hai — bill roll
> back hua to number bhi roll back. Isiliye gap nahi aata. Auto-increment column har rollback par
> ek gap chhod deta, aur statutory bill series me gap problem hai.

**Q. Tumhara design kaunse ACID properties par depend karta hai?**
> Chaaron par, par do load-bearing hain. **Atomicity** — bill, stock rows aur voucher ek
> transaction hain. **Isolation** — row locks hi concurrent billing ko safe banate hain; main
> InnoDB repeatable read use karta hoon. Consistency main application level par bhi enforce karta
> hoon, unbalanced voucher post karne se mana karke.

**Q. Core PHP kyun, Laravel kyun nahi?**
> Ye is project ke liye deliberate choice thi. Yahan saari difficulty transaction boundaries,
> locking order aur accounting posting map me hai — framework ka ORM mere aur us exact SQL ke beech
> aa jaata, aur ORM `FOR UPDATE` aur lock ordering ko aasan nahi, mushkil banata hai. Maine sirf
> PDO prepared statements rakhe, ek thin endpoint layer, aur asli logic PSR-4 service classes me —
> to structure jo framework deta hai wo phir bhi hai. Aur ye normal shared hosting par deploy ho
> jaata hai, jo ek single showroom actually kharidta hai.

**Q. Next.js me SSR kyun nahi?**
> Ye static export hai — sirf client-side rendering. Back end pure PHP shared host par hai, to
> production me Node runtime hi nahi hai. Static export ka matlab poora front end plain files hain
> jo Apache serve karta hai, aur har data authenticated REST API se aata hai. Aur isse
> authorization kabhi front-end ki zimmedari nahi banti — server decide karta hai, har request par.

**Q. Derived values increment karne ki jagah dobara calculate kyun karte ho?**
> Kyunki increment do baar lag sakta hai ya kho sakta hai. `paid_amount`, cached stock aur party
> balances har change ke baad **apne ledgers se dobara calculate** hote hain. Ledger truth hai,
> cached figure sirf cache hai — aur `verify-ledger.php` exactly yahi assert karta hai.

**Q. Galat bill ka kya karte ho? Delete karte ho?**
> Kabhi nahi. **Cancel, never delete.** Cancellation reversal stock rows likhta hai, voucher ko
> cancelled mark karta hai, aur reason ke saath audit entry likhta hai. Original bill dikhta rehta
> hai. Statutory document delete karke audit trail nahi rakha ja sakta.

**Q. Security?**
> JWT access token HTTP-only cookie me, 15 minute ki life; rotating refresh token with **reuse
> detection** — agar ek already-rotated refresh token dobara present hua, to wo stolen token hai,
> to us user ke saare sessions revoke ho jaate hain. Write operations par CSRF double-submit,
> bcrypt passwords, database-backed login rate limiting, har jagah PDO prepared statements to SQL
> injection ka surface hi nahi, aur append-only audit log.

**Q. 59 tables kyun? Ye over-normalised nahi hai?**
> Ye chhe groups me hain — auth aur RBAC, accounting aur vouchers, inventory aur rates, sales aur
> procurement, operations aur HR, settings aur audit. Count ka reason accounting side hai: ek
> double-entry system me account groups, ledger accounts, vouchers aur voucher entries alag tables
> chahiye, kyunki ek voucher ki many entries hoti hain aur balances un lines se derive hone
> chahiye, voucher par store nahi.

**Q. Metal master table kyun hai, enum kyun nahi?**
> Kyunki platinum add karne ke liye pehle paanch tables par `ALTER TABLE` karna padta tha. Dukaan
> ko code change ke bina metal add karna aana chahiye, to metals ek master table hai — aur ek
> metal banane par uska metal, uske inventory aur sales ledgers, aur uski pehli purity **ek hi
> transaction me** likhe jaate hain, kyunki inme se kuch bhi missing ho to wo metal unbillable hai.

### Mushkil sawaal — honest raho, ye maturity dikhta hai

**Q. Ye production-ready hai?**
> Core correct hai aur proven hai — saare das integrity checks pass hote hain aur concurrent
> billing safe hai. Real data se pehle main teen cheezein poori karunga: release bundle clean
> karna taaki koi source ya environment template ship na ho, fresh server ke liye manual migration
> order document karna, aur apne 23 functional test cases me se bache hue 10 execute karna. Ye
> mere report me next version ke work plan me likhe hain.

**Q. Sabse mushkil bug kaunsa tha?**
> Inclusive price ke saath line discount ho to bill ban hi nahi raha tha. Pricing code making
> charge ko subtraction se derive kar raha tha — net minus metal — jo **negative** ho jaata tha
> jab discount making charge se bada hota. Voucher map negative making charge ko skip karta tha,
> to sale voucher unbalanced aa jaata tha aur counter par "Unbalanced sale voucher" error aata tha.
> Ab metal, making aur discount — teeno same factor se scale hote hain aur remainder bade component
> par jaata hai. Seekh ye: **jab ek component doosre se bada ho sakta hai, tab usko subtraction se
> derive kabhi na karo.**

**Q. Dobara karte to kya alag karte?**
> Verification scripts **pehle** likhta. Is project ke har serious bug ko `verify-ledger.php` ne
> pakada, screens par click karke nahi mile — aur jo do wo script nahi dekh paayi, wahi do the
> jahan maine galat basis compare ki thi. Features se pehle invariants likhta, to wo mahine pehle
> pakad me aa jaate.

**Q. Sabse important design decision kya hai?**
> Ki bill, stock movement aur accounting voucher — teeno ek transaction hain. Project me baaki sab
> isi se follow hota hai.

---

## PART 5 — Exam se pehle checklist

```bash
# 1. Database up hai aur books clean hain?        (expect: All 10 checks passed)
php cli/verify-ledger.php

# 2. Concurrency prove ho rahi hai?              (expect: PASSED)
php cli/stress-billing.php 20 6
php cli/stress-billing.php --cleanup

# 3. Rate feed respond kar raha hai?             (expect: ok, ya "not published yet")
php cli/check-rate-feed.php
```

- Login **admin / admin123**, aur 403 demo ke liye ek **cashier** login ready rakhna.
- `/rates` par aaj ke rates check karna (09-12-2026 ki saari 6 purities present hain).
- Ek tagged item ka tag number kaagaz par likh lena, taaki item step par dhundhna na pade.
- Ye tabs pehle se khol kar rakhna: `/rates`, `/invoices/create`, `/inventory/movements`,
  `/reports/pnl`, `/reports/trial-balance`, `/settings`, aur project folder me ek terminal.
- **Terminal proof zaroor chalao, chahe wo poochein ya na poochein.** Wahi cheez unko yaad rahegi.

**Timing:** 90 sec opening · 10 min demo · 2 min defect story · baaki Q&A.
Agar time kam kar dein, to teen cheezein bolni zaroori hain: **ek transaction**,
**20 parallel counters, zero double sales**, aur **do reported defects, root-cause nikal kar
close kiye**.

All the best!
