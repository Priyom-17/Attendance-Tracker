import React from "react";
import { apiFetch } from "./src/Utility/api";

export default class Users extends React.Component {
  constructor(props) {
    super(props);
    this.state = {
      error: null,
      isLoaded: false,
      users: [],
    };
  }

  componentDidMount() {
    apiFetch("/users")
      .then(async (response) => {
        if (!response.ok) {
          throw new Error(`Unable to load users (HTTP ${response.status})`);
        }
        return response.json();
      })
      .then((result) => {
        this.setState({
          isLoaded: true,
          users: result.users || [],
        });
      })
      .catch((error) => {
        this.setState({
          isLoaded: true,
          error,
        });
      });
  }

  render() {
    const { error, isLoaded, users } = this.state;

    if (error) {
      return <div role="alert">Error: {error.message}</div>;
    }

    if (!isLoaded) {
      return <div>Loading...</div>;
    }

    return (
      <ul>
        {users.map((user) => (
          <li key={user.id}>
            {user.name} : {user.email}
          </li>
        ))}
      </ul>
    );
  }
}
