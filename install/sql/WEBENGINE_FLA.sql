
/****** Object:  Table [dbo].[WEBENGINE_FLA]    Script Date: 29/07/2025 19:39:15 ******/
SET ANSI_NULLS OFF

SET QUOTED_IDENTIFIER ON

SET ANSI_PADDING OFF

CREATE TABLE [dbo].[WEBENGINE_FLA](
	[id] [int] IDENTITY(1,1) NOT NULL,
	[username] [varchar](50) NOT NULL,
	[ip_address] [varchar](50) NOT NULL,
	[unlock_timestamp] [varchar](50) NOT NULL,
	[failed_attempts] [int] NOT NULL,
	[timestamp] [varchar](50) NOT NULL
) ON [PRIMARY]


SET ANSI_PADDING OFF

