/// <reference types="vite/client" />

declare module "*.vue" {
  import type { DefineComponent } from "vue";
  // eslint-disable-next-line @typescript-eslint/no-explicit-any, @typescript-eslint/ban-types
  const component: DefineComponent<{}, {}, any>;
  export default component;
}

declare module "sweetalert2/dist/sweetalert2.js" {
  import Swal from "sweetalert2";
  export default Swal;
}

declare module "qrcode" {
  const qrcode: any;
  export default qrcode;
}
