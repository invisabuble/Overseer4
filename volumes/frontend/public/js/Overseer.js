import { OSN_Client } from "./OSN.js";
import { Components } from "./Components.js";

export function start_OSN ({ user, token }) {
    window.OSN_Client = OSN_Client;
    window.OSN_Client.connect(8765, user, token);
}
