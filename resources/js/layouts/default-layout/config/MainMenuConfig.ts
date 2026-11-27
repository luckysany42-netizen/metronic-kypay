import type { MenuItem } from "@/layouts/default-layout/config/types";

const MainMenuConfig: Array<MenuItem> = [
  {
    pages: [
      {
        heading: "Dashboard",
        route: "/dashboard",
        keenthemesIcon: "element-11",
        bootstrapIcon: "bi-app-indicator",
      },
    ],
  },
  {
    heading: "KyPay",
    route: "/kypay",
    pages: [
      {
        sectionTitle: "KyPay Payment",
        route: "/kypay",
        keenthemesIcon: "wallet",
        bootstrapIcon: "bi-wallet2",
        sub: [
          {
            heading: "Approval Top Up",
            route: "/kypay/topup-approval",
          },
          {
            heading: "Metode Pembayaran",
            route: "/kypay/payment-methods",
          },
          {
            heading: "Kategori Merchant",
            route: "/kypay/merchant-categories",
          },
          {
            heading: "Kelola Merchant",
            route: "/kypay/merchants",
          },
        ],
      },
      // ✅ Tambahan baru
      {
        sectionTitle: "Manajemen User",
        route: "/admin",
        keenthemesIcon: "people",
        bootstrapIcon: "bi-people-fill",
        sub: [
          {
            heading: "Daftar User",
            route: "/admin/users",
          },
        ],
      },
    ],
  },
];

export default MainMenuConfig;