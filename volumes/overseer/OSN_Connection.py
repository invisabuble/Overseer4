import uuid
import json
import time
import asyncio
import websockets
import contextlib

from OSN_Database import ODB


class OSN_Function :
    def __init__ (self, websocket) :
        # Get the creation time of this object.
        self.creation_time = time.time()

        # Get details required for the connection
        self.websocket = websocket

        # Attach connection information from the websocket to this object.
        for key, value in websocket.connection_dict.items():
            setattr(self, key, value)

        # Generate a random uuid for now.
        self.UUID = str(uuid.uuid4())

        # Setup the send queue and the writer task.
        self.send_queue = asyncio.Queue(maxsize=200)
        self.writer_task = asyncio.create_task(self._writer())


    async def _writer (self) :
        """
        Drain the send queue and perform an actual websocket write.
        """
        while True:
            payload = await self.send_queue.get()
            try:
                await self.websocket.send(payload)
            except websockets.exceptions.ConnectionClosed:
                break
            except Exception:
                print(f"{self.UUID} failed to send payload")
            finally:
                self.send_queue.task_done()


class  OSN_Connection (OSN_Function):

    # Object to hold all connection objects.
    Connections = {}
    ODB = ODB()

    def __init__ (self, *args, **kwargs) :
        """
        Initialise a connection to the Overseer Network.
        """
        super().__init__(*args, **kwargs)

        # Keep a record of the state of this connection.
        self.state = {}

        # Add this connection to the global Connections object.
        OSN_Connection.Connections[self.UUID] = self


    async def send (self, message, sender) :
        """
        Send a message across the OSN.
        """
        # Wrap the sent message in a standard template.
        OSN_Message = {
            **message,
            "UUID" : sender.UUID,
            "VALID" : sender.VALIDATED
        }

        # Stringify the payload.
        payload = json.dumps(OSN_Message)

        # Try to put the payload in the queue,
        try :
            self.send_queue.put_nowait(payload)
        # Drop the oldest message if the client cant keep up.
        except asyncio.QueueFull :
            self.send_queue.get_nowait()
            self.send_queue.task_done()
            self.send_queue.put_nowait(payload)


    async def receive (self) :
        """
        Receive messages from the websocket server.
        """
        async for message in self.websocket :
            try:
                # Save the sent state.
                self.state = json.loads(message)

                # Forward any messages to all connection objects that share the same user as this connection.            
                for connection in list(OSN_Connection.Connections.values()) :
                    if connection.USER == self.USER and connection.UUID != self.UUID :
                        await connection.send(self.state, self)

            except Exception as e:
                print(f"Could not parse message from {self.UUID} : {message}")


    async def close (self) :
        """
        Close the connection to the OSN.
        """
        # Delete this object from the global connections.
        OSN_Connection.Connections.pop(self.UUID, None)

        # Cancel the writer task.
        self.writer_task.cancel()
        try :
            # Close the websocket.
            await self.websocket.close()
        finally:
            with contextlib.suppress(asyncio.CancelledError):
                await self.writer_task