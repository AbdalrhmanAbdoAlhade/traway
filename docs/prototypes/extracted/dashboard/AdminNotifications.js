
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, read: {} }; }
  renderVals() {
    const tabSt = (on) => 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9');
    const N = [["ش", "طلب انضمام جديد: سفريات الأفق", "شركة سياحة · القاهرة · كل المستندات مرفوعة", "منذ 20 دقيقة", "AdminPartnerReview.dc.html", 1, "gold"], ["ف", "طلب انضمام: فندق مرسى البحر", "ناقصه مستند — ترخيص المنشأة الفندقية", "منذ ساعة", "AdminPartnerReview.dc.html", 1, "red"], ["م", "مستند منتهي: جولدن تورز", "رخصة السياحة انتهت — المستحقات اتعلّقت تلقائيًا", "منذ 3 ساعات", "AdminPartnerDetails.dc.html", 1, "red"], ["ت", "مستحقات جاهزة للتحويل", "2 شركاء · 1.71M ج.م · دورة 1-15 نوفمبر", "اليوم 9 ص", "AdminFinance.dc.html", 0, "teal"], ["e", "مزامنة eSIM: 12 باقة جديدة", "الباقات الجديدة مخفية لحد ما تفعّلها", "أمس", "AdminEsim.dc.html", 0, "blue"], ["ع", "طلب حذف حساب: هبة سمير", "العميل طلب حذف حسابه من التطبيق", "أمس", "AdminCustomerDetails.dc.html", 0, "gold"], ["ح", "استرداد: TW-48184", "إلغاء حجز فندق النيل جراند · 9,800 ج.م", "منذ يومين", "AdminBookings.dc.html", 0, "green"]];
    const C = { gold: ['#FFF1CC', '#6E4A00'], green: ['#DDF3E6', '#0B5F3A'], red: ['#FDE7E5', '#A21C12'], teal: ['#E1EFEA', '#0B5A55'], blue: ['#E3ECF8', '#1D4F91'] };
    const s = this.state;
    const unread = (i) => N[i][5] && !s.read[i] && !s.all;
    const list = N.map((n, i) => [n, i]).filter(p => s.tab === 0 || unread(p[1]));
    const cnt = N.filter((_, i) => unread(i)).length;
    return {
      tabs: [['الكل', 0], ['غير مقروءة (' + cnt + ')', 1]].map((t, i) => ({ label: t[0], on: i === s.tab ? 'true' : 'false', pick: () => this.setState({ tab: i }), style: tabSt(i === s.tab) })),
      readAll: () => this.setState({ all: true }), empty: list.length === 0,
      list: list.map(p => { const n = p[0], i = p[1], u = unread(i), c = C[n[6]]; return { letter: n[0], title: n[1], sub: n[2], time: n[3], href: n[4],
        read: () => { const read = Object.assign({}, s.read); read[i] = true; this.setState({ read }); },
        style: 'display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: 14px; text-decoration: none; color: #0B4235; border-bottom: 1px solid #EEF2EA; ' + (u ? 'background: #F7FAF3' : 'background: #FFFFFF'),
        iconBox: 'width: 44px; height: 44px; border-radius: 12px; font-weight: 800; font-size: 15px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: ' + c[0] + '; color: ' + c[1],
        dot: 'width: 9px; height: 9px; border-radius: 5px; display: block; background: ' + (u ? '#E8A400' : 'transparent') }; })
    };
  }
}
