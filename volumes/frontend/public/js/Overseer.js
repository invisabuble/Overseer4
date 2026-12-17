import { OSN_Client } from "./OSN.js";

// Get the host location of the frontend.
// This same location is also the host of the WSS.
var OSN_host = window.location.origin;
const ipAddressRegex = /(?<=https?:\/\/).*/g;
window.OSN_host = OSN_host.match(ipAddressRegex);


window.OSN_Client = OSN_Client;

