import os
import ssl
import hmac
import signal
import asyncio
import websockets

from http import HTTPStatus
from urllib.parse import urlsplit, parse_qs

from OSN_Connection import OSN_Connection as OSNC


# Stop signal for OSN.
stop_event = None


async def Validate_Connection (connection_dict) :
    """
    Validate the passed information within the database.
    """
    # Get the passed users secret key.
    row = await OSNC.ODB.call_procedure("get_user_property", connection_dict["USER"], "secret_key")

    # If the row doesnt get returned then validation fails.
    if not row or not row[0]:
        return False

    return hmac.compare_digest(row[0].encode(), connection_dict["KEY"].encode())
    

async def Authenticator (websocket, Request) :
    """
    Authenticate an incoming connection.
    """
    parsed = parse_qs(urlsplit(Request.path).query)

    # Get the connection parameters.
    connection_dict = {}
        
    for key in ["USER", "KEY"] :
        value = parsed.get(key, [None])[0]
        # Reject the connection if a key/value pair is missing.
        if not value :
            return websocket.respond(HTTPStatus.BAD_REQUEST, "Bad path\n")
        connection_dict[key] = value

    # Validate extracted information and delete the secret key.
    connection_dict["VALIDATED"] = await Validate_Connection(connection_dict)
    del connection_dict["KEY"]

    # Save the connection dict inside the websocket.
    websocket.connection_dict = connection_dict


async def OSN_Handler (websocket) :
    """
    Handler method for OSN.
    """
    Connection = None

    # Attempt to create a connection from an incoming websocket and path.
    try :
        Connection = OSNC(websocket)
        # Await messages from the connection.
        await Connection.receive()

    except websockets.exceptions.ConnectionClosed as e :
        print(f"Connection {Connection.UUID if Connection else '?'} closed")

    except Exception as e :
        print(f"Error with connection {Connection.UUID if Connection else '?'} : {e}")

    # Close the connection.
    finally :
        if Connection is not None :
            await Connection.close()


async def main () :
    """
    Async method to run the Overseer Network.
    """

    # Create the ssl context for the server.
    ssl_context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    ssl_context.load_cert_chain(
        certfile = "/certs/overseer/overseer-server.crt",
        keyfile  = "/certs/overseer/overseer-server.key"
    )

    # Get the details for running the server.
    HOST = os.getenv("OSN_HOST")
    PORT = int(os.getenv("OSN_PORT"))
    PINT = int(os.getenv("OSN_PINT"))
    PTOT = int(os.getenv("OSN_PTOT"))

    # Initialise the database connection instance within the connection object
    await OSNC.ODB.init_connection()

    # Start the websocket server.
    async with websockets.serve(
        OSN_Handler,
        HOST,
        PORT,
        ssl=ssl_context,
        process_request=Authenticator,
        ping_interval=PINT,
        ping_timeout =PTOT
    ) as OSN :
        print(f"OSN started @ {HOST}:{PORT}")

        await stop_event.wait()
        OSN.close()
        await OSN.wait_closed()
        await OSNC.ODB.close()

        print(f"OSN shutdown successfully.")


if (__name__ == "__main__") :
    """
    Run the server as an event loop
    """
    loop = asyncio.new_event_loop()
    asyncio.set_event_loop(loop)

    stop_event = asyncio.Event()
    for sig in (signal.SIGINT, signal.SIGTERM):
        loop.add_signal_handler(sig, stop_event.set)

    try:
        loop.run_until_complete(main())
    finally:
        loop.close()