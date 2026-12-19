// The Vercel CLI puts this PC's name (Japanese) into an HTTP header and crashes.
// Inside the Vercel process only, report an ASCII host name instead.
const os = require("os");
os.hostname = () => "dora-pc";
