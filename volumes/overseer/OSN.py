import os
import ssl
import signal
import asyncio
import websockets

from OSN_Connection import OSN_Connection as OSNC
from OSN_Database import ODB


# Stop signal for OSN.
stop_event = None


async def Authenticator (websocket, Request) :
    """
    Authenticate an incoming connection.
    """
    websocket.user = "Overseer_Admin"
    return None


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

    # Create the database connection instance within the connection object
    OSNC.ODB = ODB()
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