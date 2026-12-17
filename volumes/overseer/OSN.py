import os
import ssl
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
    # Get the passed users token.
    row = await OSNC.ODB.call_procedure("check_token", connection_dict["TOKEN"], connection_dict["USER"])

    # If the row doesnt get returned then validation fails.
    return bool(row)
    

async def Authenticator (websocket, Request) :
    """
    Authenticate an incoming connection.
    """
    parsed = parse_qs(urlsplit(Request.path).query)

    # Get the connection parameters.
    connection_dict = {}
    
    # Pull required information from the path.
    for key in ["USER", "TOKEN"] :
        value = parsed.get(key, [None])[0]
        connection_dict[key] = value

    # The only essential property within the path is the USER.
    # If the user is not present reject the connection.
    if not connection_dict['USER'] :
        return websocket.respond(HTTPStatus.BAD_REQUEST, "Bad path\n")

    # Validate extracted information and delete the secret key.
    connection_dict["VALIDATED"] = await Validate_Connection(connection_dict)
    del connection_dict["TOKEN"]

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