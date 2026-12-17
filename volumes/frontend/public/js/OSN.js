class OSN_client {
    constructor () {}

    // Connection initiated via PHP on dashboard.
    connect (Port, User, Token) {
        // Construct the connection url from passed parameters.
        var connection_url = `wss:\\${location.hostname}:${Port}/?USER=${User}&TOKEN=${Token}`;
        this.wss = new WebSocket(connection_url);

        this.wss.onopen = () => {
            console.log("Connected to OSN.");
        }

        this.wss.onmessage = (event) => {
            console.log(JSON.parse(event.data));
        }

        this.wss.onclose = (event) => {
            console.log("Disconnected from OSN.");
        }
    }

    OSN_Send (message) {
        this.wss.send(JSON.stringify(message));
    }
}

export const OSN_Client = new OSN_client;